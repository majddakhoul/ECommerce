#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"
. ./lib.sh

STAMP="$(date +%s)-${RANDOM}"
EMAIL="proof-${STAMP}@example.com"
PASSWORD="Pw-${STAMP}-Zq7"
CORRELATION_ID="proof4-${STAMP}"
START_NS=$(now_ns)

echo "Registering ${EMAIL} with a password nobody else uses"
curl -fsS -X POST "${API}/auth/register" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "X-Correlation-Id: ${CORRELATION_ID}" \
  -d "{\"name\":\"Proof ${STAMP}\",\"email\":\"${EMAIL}\",\"password\":\"${PASSWORD}\",\"password_confirmation\":\"${PASSWORD}\"}" > /dev/null

echo "Logging in and using the token once"
TOKEN=$(curl -fsS -X POST "${API}/auth/login" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "X-Correlation-Id: ${CORRELATION_ID}" \
  -d "{\"email\":\"${EMAIL}\",\"password\":\"${PASSWORD}\"}" | json_get data.access_token)

curl -fsS -H "Authorization: Bearer ${TOKEN}" -H "Accept: application/json" \
  -H "X-Correlation-Id: ${CORRELATION_ID}" "${API}/auth/me" > /dev/null

echo "Waiting for the logs to reach Loki"
sleep 8

CONTROL=$(loki_query "{service=~\".+\"} |= \"${CORRELATION_ID}\"" "${START_NS}" | loki_count)
PASSWORD_HITS=$(loki_query "{service=~\".+\"} |= \"${PASSWORD}\"" "${START_NS}" | loki_count)
TOKEN_HITS=$(loki_query "{service=~\".+\"} |= \"${TOKEN}\"" "${START_NS}" | loki_count)

echo
echo "  lines written for these three requests (control): ${CONTROL}"
echo "  lines containing the password:                    ${PASSWORD_HITS}"
echo "  lines containing the token:                       ${TOKEN_HITS}"
echo

if [ "${CONTROL}" -eq 0 ]; then
  echo "INCONCLUSIVE: the control search found nothing, so Loki is not receiving logs yet."
  exit 2
fi

if [ "${PASSWORD_HITS}" -eq 0 ] && [ "${TOKEN_HITS}" -eq 0 ]; then
  echo "PASS: the requests were logged, and neither the password nor the token appears anywhere."
else
  echo "FAIL: a secret reached the logs."
  exit 1
fi
