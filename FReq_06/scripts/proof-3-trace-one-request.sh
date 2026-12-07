#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"
. ./lib.sh

EMAIL="${DEMO_EMAIL:-user@example.com}"
PASSWORD="${DEMO_PASSWORD:-password}"
SERVICES='nginx|app[0-9]+|inventory-service|worker[0-9]+|consumer'
CORRELATION_ID="proof-$(date +%s)-${RANDOM}"
START_NS=$(now_ns)

echo "Logging in as ${EMAIL}"
TOKEN=$(login "${EMAIL}" "${PASSWORD}")

echo "Choosing a product that is in stock"
PRODUCT_ID=$(curl -fsS -H "Authorization: Bearer ${TOKEN}" -H "Accept: application/json" "${API}/products?per_page=20" \
  | python3 -c "
import json, sys
products = json.load(sys.stdin)['data']
print(next(p['id'] for p in products if p.get('stock', 0) > 0))
")

echo "Placing one order with X-Correlation-Id: ${CORRELATION_ID}"
curl -fsS -X POST "${API}/orders" \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "X-Correlation-Id: ${CORRELATION_ID}" \
  -d "{\"items\":[{\"product_id\":${PRODUCT_ID},\"quantity\":1}]}" > /dev/null

QUERY="{service=~\"${SERVICES}\"} |= \"${CORRELATION_ID}\""
echo "Waiting for the worker to send the mail and for Alloy to ship the logs"

RESULT=""
for _ in $(seq 1 30); do
  sleep 2
  RESULT=$(loki_query "${QUERY}" "${START_NS}")
  if printf '%s' "${RESULT}" | has_service worker; then
    break
  fi
done

echo
echo "Every line that carries ${CORRELATION_ID}, oldest first:"
echo
printf '%s' "${RESULT}" | print_timeline

echo
FAILED=0
for hop in nginx app inventory-service worker; do
  if printf '%s' "${RESULT}" | has_service "${hop}"; then
    echo "  found  ${hop}"
  else
    echo "  MISSING  ${hop}"
    FAILED=1
  fi
done

echo
if [ "${FAILED}" -eq 0 ]; then
  echo "PASS: one id followed the request through the edge, the application, gRPC and the queue."
else
  echo "FAIL: at least one hop did not log the id. See docs/troubleshooting.md."
  exit 1
fi

echo "The same search in Grafana: http://localhost:${GRAFANA_PORT}/d/ecommerce-logs-trace?var-correlation_id=${CORRELATION_ID}"
