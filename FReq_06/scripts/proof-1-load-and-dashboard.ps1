$grafanaPort = if ($env:GRAFANA_PORT) { $env:GRAFANA_PORT } else { 3000 }

Write-Host "Open the dashboard first, then watch it move:"
Write-Host "  http://localhost:$grafanaPort/d/ecommerce-system-health"
Write-Host ""
Write-Host "Starting the k6 read-scale load (500 requests over 120s, split across app1/app2/app3)..."

docker compose --profile tools run --rm k6 run /scripts/scale.js

Write-Host ""
Write-Host "While it ran, the dashboard should have shown:"
Write-Host "  - Requests per instance climbing on all three instances"
Write-Host "  - p95 response time staying in a sane, flat range"
Write-Host "  - 5xx errors staying at, or near, zero"
Write-Host "  - Queue size rising and then draining back down"
