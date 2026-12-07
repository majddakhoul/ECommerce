#!/usr/bin/env bash

BASE_URL="${BASE_URL:-http://localhost:8000}"
API_VERSION="${API_VERSION:-v6}"
MODE="${MODE:-async}"
LOKI_PORT="${LOKI_PORT:-3100}"
PROMETHEUS_PORT="${PROMETHEUS_PORT:-9090}"
ALERTMANAGER_PORT="${ALERTMANAGER_PORT:-9093}"
GRAFANA_PORT="${GRAFANA_PORT:-3000}"
MAILPIT_UI_PORT="${MAILPIT_UI_PORT:-8025}"
API="${BASE_URL}/api/${API_VERSION}/${MODE}"

json_get() {
  python3 -c "
import json, sys
value = json.load(sys.stdin)
for part in sys.argv[1].split('.'):
    value = value[int(part)] if isinstance(value, list) else value[part]
print(value)
" "$1"
}

now_ns() {
  python3 -c 'import time; print(time.time_ns())'
}

login() {
  curl -fsS -X POST "${API}/auth/login" \
    -H "Content-Type: application/json" -H "Accept: application/json" \
    -d "{\"email\":\"$1\",\"password\":\"$2\"}" | json_get data.access_token
}

loki_query() {
  local query="$1" start_ns="$2" limit="${3:-500}"
  curl -fsS -G "http://localhost:${LOKI_PORT}/loki/api/v1/query_range" \
    --data-urlencode "query=${query}" \
    --data-urlencode "start=${start_ns}" \
    --data-urlencode "end=$(now_ns)" \
    --data-urlencode "limit=${limit}" \
    --data-urlencode "direction=forward"
}

loki_count() {
  python3 -c "
import json, sys
data = json.load(sys.stdin)
print(sum(len(stream.get('values', [])) for stream in data.get('data', {}).get('result', [])))
"
}

print_timeline() {
  python3 -c "
import datetime, json, sys
data = json.load(sys.stdin)
rows = []
for stream in data.get('data', {}).get('result', []):
    service = stream.get('stream', {}).get('service', '?')
    for ts, line in stream.get('values', []):
        try:
            body = json.loads(line)
        except ValueError:
            body = {'message': line.strip()}
        rows.append((int(ts), service, body))
rows.sort(key=lambda row: row[0])
for ts, service, body in rows:
    when = datetime.datetime.fromtimestamp(ts / 1e9).strftime('%H:%M:%S.%f')[:-3]
    detail = ' '.join(f'{k}={body[k]}' for k in ('method', 'path', 'status', 'rpc', 'order_id', 'kind', 'alertname', 'instance') if k in body)
    print(f'{when}  {service:<18} {str(body.get(\"level\", \"\")):<8} {body.get(\"message\", \"\")}  {detail}')
"
}

has_service() {
  python3 -c "
import json, sys
data = json.load(sys.stdin)
services = {stream.get('stream', {}).get('service', '') for stream in data.get('data', {}).get('result', [])}
sys.exit(0 if any(name.startswith(sys.argv[1]) for name in services) else 1)
" "$1"
}
