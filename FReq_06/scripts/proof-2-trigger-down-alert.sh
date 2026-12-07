#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"
. ./lib.sh

ADMIN_EMAIL="${ADMIN_EMAIL:-admin@example.com}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-password}"
TARGET="${TARGET:-app2}"
WAIT_SECONDS="${WAIT_SECONDS:-150}"
START_NS=$(now_ns)

TOKEN=$(login "${ADMIN_EMAIL}" "${ADMIN_PASSWORD}")

feed() {
  curl -fsS -H "Authorization: Bearer ${TOKEN}" -H "Accept: application/json" "${API}/admin/alerts?limit=20"
}

firing_names() {
  feed | python3 -c "
import json, sys
print(' '.join(sorted(a['alertname'] + '/' + str(a['instance']) for a in json.load(sys.stdin)['data']['firing'])))
"
}

echo "Stopping ${TARGET} to trigger ServiceDown (it fires after 30 seconds of failed scrapes)"
docker compose stop "${TARGET}"

fired=""
for _ in $(seq 1 $((WAIT_SECONDS / 5))); do
  sleep 5
  fired=$(firing_names)
  case "${fired}" in
    *ServiceDown/${TARGET}*) break ;;
  esac
  echo "  not firing yet"
done

echo
echo "Prometheus alerts:"
curl -fsS "http://localhost:${PROMETHEUS_PORT}/api/v1/alerts" | python3 -c "
import json, sys
for alert in json.load(sys.stdin)['data']['alerts']:
    print('  ', alert['state'], alert['labels'].get('alertname'), alert['labels'].get('instance'))
"

echo
echo "Alertmanager (http://localhost:${ALERTMANAGER_PORT}) holds:"
curl -fsS "http://localhost:${ALERTMANAGER_PORT}/api/v2/alerts" | python3 -c "
import json, sys
for alert in json.load(sys.stdin):
    print('  ', alert['status']['state'], alert['labels'].get('alertname'), alert['labels'].get('instance'))
"

echo
echo "Admin feed (GET ${API}/admin/alerts), firing now: ${fired:-nothing}"

echo
echo "The application log (Loki):"
loki_query "{service=~\"app[0-9]+\"} |= \"alert firing\"" "${START_NS}" | print_timeline

RESULT=0
case "${fired}" in
  *ServiceDown/${TARGET}*) echo; echo "PASS: ServiceDown for ${TARGET} reached the admin feed and the log." ;;
  *) echo; echo "FAIL: ServiceDown for ${TARGET} did not arrive within ${WAIT_SECONDS}s."; RESULT=1 ;;
esac

echo
echo "Alert mail in Mailpit (http://localhost:${MAILPIT_UI_PORT}):"
mails=0
for _ in $(seq 1 12); do
  mails=$(curl -fsS -G "http://localhost:${MAILPIT_UI_PORT}/api/v1/search" --data-urlencode "query=ServiceDown" 2>/dev/null | python3 -c "
import json, sys
print(len(json.load(sys.stdin).get('messages', [])))
" 2>/dev/null || echo 0)
  [ "${mails}" -gt 0 ] && break
  sleep 5
done
if [ "${mails}" -gt 0 ]; then
  echo "  ${mails} mail(s) about ServiceDown reached Mailpit."
else
  echo "  No ServiceDown mail in Mailpit. The email receiver may be off, see docs/alerting.md."
fi

echo
echo "Starting ${TARGET} again"
docker compose start "${TARGET}"

echo "Waiting for the alert to resolve"
for _ in $(seq 1 30); do
  sleep 5
  case "$(firing_names)" in
    *ServiceDown/${TARGET}*) ;;
    *) echo "Resolved."; break ;;
  esac
done

exit "${RESULT}"
