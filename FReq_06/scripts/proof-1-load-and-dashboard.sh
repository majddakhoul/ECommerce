#!/usr/bin/env bash
set -euo pipefail

GRAFANA_PORT="${GRAFANA_PORT:-3000}"

echo "Open the dashboard first, then watch it move:"
echo "  http://localhost:${GRAFANA_PORT}/d/ecommerce-system-health"
echo
echo "Starting the k6 read-scale load (500 requests over 120s, split across app1/app2/app3)..."

docker compose --profile tools run --rm k6 run /scripts/scale.js

echo
echo "While it runs, the dashboard should show:"
echo "  - Requests per instance climbing on all three instances"
echo "  - p95 response time staying in a sane, flat range"
echo "  - 5xx errors staying at (or near) zero"
echo "  - Queue size rising and then draining back down"
