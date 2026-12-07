# Commands

> Part of the [ECommerce](../../README.md) repository, requirement 6 ([FReq_06](../README.md)).

<p align="center">
<img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12">
<img src="https://img.shields.io/badge/React-18-61DAFB?logo=react&logoColor=black" alt="React 18">
<img src="https://img.shields.io/badge/Go-1.24-00ADD8?logo=go&logoColor=white" alt="Go 1.24">
<img src="https://img.shields.io/badge/RabbitMQ-3.13-FF6600?logo=rabbitmq&logoColor=white" alt="RabbitMQ 3.13">
<img src="https://img.shields.io/badge/Prometheus-metrics-E6522C?logo=prometheus&logoColor=white" alt="Prometheus">
<img src="https://img.shields.io/badge/Grafana-dashboards-F46800?logo=grafana&logoColor=white" alt="Grafana">
<img src="https://img.shields.io/badge/Loki-logs-F5A800?logo=grafana&logoColor=white" alt="Loki">
<img src="https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white" alt="Docker">
<img src="https://img.shields.io/badge/license-MIT-green" alt="MIT License">
</p>

[Repository](../../README.md) · [Requirement 1](../../FReq_01/README.md) · [Requirements 2 and 3](../../FReq_02_03/README.md) · [Requirement 4](../../FReq_04/README.md) · [Requirement 5](../../FReq_05/README.md) · [Requirement 6](../README.md) · [Documentation hub](../../docs/README.md)

[Documentation index](README.md) · [Architecture](architecture.md) · [Monitoring](monitoring.md) · [Alerting](alerting.md) · [Logging and tracing](logging-and-tracing.md) · [Proofs](proofs.md) · [Commands](commands.md) · [Scaling](scaling.md) · [Realtime](realtime.md) · [Reliability](reliability.md) · [Configuration](configuration.md) · [Docker](docker.md) · [Local set-up](local-setup.md) · [Load testing](load-testing.md) · [Testing](testing.md) · [Security](security.md) · [Compliance](compliance.md) · [Troubleshooting](troubleshooting.md) · [Verification status](verification-status.md) · [Run log](run-log.md)

**ملخص بالعربية.** يجمع هذا الملف كل الأوامر اللازمة لتشغيل الطلب السادس واختباره، وتحته شرح لكل أمر بالإنكليزية. الأوامر مكتوبة لـ PowerShell على ويندوز إلا عند ذكر bash.

Every command that this requirement needs, each followed by what it does. Related: [proofs.md](proofs.md) explains the four demonstrations, [testing.md](testing.md) explains the tests, [configuration.md](configuration.md) lists the variables, [troubleshooting.md](troubleshooting.md) covers failures.

## Contents

- [Prepare](#prepare)
- [Open the tools](#open-the-tools)
- [Proofs](#proofs)
- [Manual checks](#manual-checks)
- [Static validation](#static-validation)
- [Tests](#tests)
- [API versions](#api-versions)
- [Postman](#postman)

## Prepare

Commands for PowerShell on Windows unless the block says `bash`. Run them from the folder `FReq_06`.

```powershell
Copy-Item .env.example .env
```

Creates the local `.env` from the template. It is the only file that holds secrets, and it is never committed.

```powershell
docker run --rm php:8.3-cli php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

Generates a random value. Use it for `APP_KEY` (prefix `base64:`), `JWT_SECRET`, `REVERB_APP_KEY` and `REVERB_APP_SECRET`.

```powershell
docker compose up --build -d
```

Builds the three images and starts the whole platform in the background, including Prometheus, Alertmanager, Grafana, Loki and Alloy. The first build is slow because the gRPC PHP extension is compiled.

```powershell
docker compose ps
```

Lists the containers and their health. `migrate` shows only with `-a` because it exits with code 0 when it finishes.

```powershell
docker compose down
```

Stops and removes the containers and keeps the volumes, so data and metric history stay.

```powershell
docker compose down -v
```

Also removes the volumes: databases, Redis, RabbitMQ, Prometheus, Grafana, Loki. Use it for a clean start.

## Open the tools

```powershell
start http://localhost:3000
```

Opens Grafana. The home page is the dashboard `ECommerce - Is the system OK?`. Sign in with `GRAFANA_ADMIN_USER` and `GRAFANA_ADMIN_PASSWORD`.

```powershell
start http://localhost:9090/targets
```

Opens the Prometheus target list. Every target must be `UP`.

```powershell
start http://localhost:9093
```

Opens Alertmanager, which shows the alerts it holds.

```powershell
start http://localhost:5173/admin/alerts
```

Opens the admin alert page of the web client. Sign in as `admin@example.com`.

```powershell
start http://localhost:15672
```

Opens RabbitMQ management (guest, guest) to see the queue behind the `Queue size` panel.

## Proofs

```bash
./scripts/proof-1-load-and-dashboard.sh
```

Runs the k6 distribution scenario while you watch the dashboard. See [proof 1](proofs.md#proof-1-load-with-the-dashboard).

```powershell
.\scripts\proof-1-load-and-dashboard.ps1
```

The same proof in PowerShell.

```bash
./scripts/proof-2-trigger-down-alert.sh
```

Stops `app2`, waits for `ServiceDown`, shows it in Prometheus, Alertmanager, the admin feed and the log, then starts `app2` and waits for the resolution. See [proof 2](proofs.md#proof-2-stop-a-service-and-see-the-alert).

```bash
TARGET=app1 WAIT_SECONDS=120 ./scripts/proof-2-trigger-down-alert.sh
```

The same proof against another instance and a shorter wait. `TARGET` must be a compose service that Prometheus scrapes, which are `app1`, `app2` and `app3`.

```powershell
.\scripts\proof-2-trigger-down-alert.ps1
```

The same proof in PowerShell.

```bash
./scripts/proof-3-trace-one-request.sh
```

Places one order with a chosen correlation id and prints every log line that carries it, from nginx to the worker. See [proof 3](proofs.md#proof-3-trace-one-request-by-one-id).

```powershell
.\scripts\proof-3-trace-one-request.ps1
```

The same proof in PowerShell.

```bash
./scripts/proof-4-no-secrets-in-logs.sh
```

Registers a user, logs in, and searches Loki for the password and the token. See [proof 4](proofs.md#proof-4-no-secret-reaches-the-logs).

```powershell
.\scripts\proof-4-no-secrets-in-logs.ps1
```

The same proof in PowerShell.

```powershell
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
```

Allows the `.ps1` scripts for the current window only. Run it once per PowerShell window.

## Manual checks

```bash
docker compose exec prometheus wget -qO- http://app1:8000/metrics
```

Prints the Prometheus text of `app1` from inside the Docker network. nginx refuses `/metrics` on port 8000 on purpose. Use `app2` or `app3` to read the other instances.

```bash
curl -i http://localhost:8000/api/v6/async/products?per_page=1
```

Shows the headers of a request. `X-Correlation-Id` is generated at the edge, `X-Served-By` names the instance.

```bash
curl -i -H "X-Correlation-Id: my-trace-0001" http://localhost:8000/api/v6/async/products?per_page=1
```

Sends your own id. It is echoed unchanged because it has 8 to 64 safe characters.

```bash
curl "http://localhost:9090/api/v1/query?query=count(up==0)"
```

Asks Prometheus how many targets are down. An empty result means none.

```bash
curl http://localhost:9090/api/v1/rules
```

Lists the loaded rules. `ServiceDown`, `HighServerErrorRate` and `QueueBacklogGrowing` must appear.

```bash
curl http://localhost:9093/api/v2/alerts
```

Lists the alerts that Alertmanager holds.

```bash
curl -G http://localhost:3100/loki/api/v1/query_range --data-urlencode 'query={service=~".+"} |= "my-trace-0001"'
```

Searches every service log for one correlation id.

```powershell
docker compose logs -f app1
```

Follows the JSON log of one Laravel instance. Alert lines have the messages `alert firing` and `alert resolved`.

```powershell
docker compose stop app2
```

Stops one instance by hand, which makes `ServiceDown` fire after 30 seconds.

```powershell
docker compose start app2
```

Starts it again, which resolves the alert.

```powershell
docker compose up -d --force-recreate alertmanager
```

Recreates Alertmanager so that it renders its configuration again after you changed the Gmail or Telegram values in `.env`.

```powershell
docker compose exec alertmanager cat /tmp/alertmanager.yml
```

Shows the rendered configuration. Check the receivers that exist. It contains the credentials you supplied, so do not paste it anywhere.

## Static validation

```powershell
docker compose config -q
```

Checks that the compose file resolves with the current `.env`. No output means success.

```powershell
docker run --rm --entrypoint promtool -v ${PWD}/docker/prometheus:/etc/prometheus prom/prometheus:v2.55.1 check rules /etc/prometheus/alerts.yml
```

Validates the three alert rules with the real tool. Not run in the authoring environment.

```powershell
docker run --rm --entrypoint promtool -v ${PWD}/docker/prometheus:/etc/prometheus prom/prometheus:v2.55.1 check config /etc/prometheus/prometheus.yml
```

Validates the Prometheus configuration and the rule file it references.

```powershell
docker compose exec alertmanager amtool check-config /tmp/alertmanager.yml
```

Validates the rendered Alertmanager configuration with the real tool, inside the running container that rendered it. Not run in the authoring environment.

```powershell
docker run --rm -v ${PWD}/docker/nginx/nginx.conf:/etc/nginx/nginx.conf:ro nginx:1.30.2-alpine nginx -t
```

Checks the nginx syntax. The upstream host names do not resolve outside the compose network, which `nginx -t` may report, so run it with `docker compose exec nginx nginx -t` when the stack is up.

```powershell
python -c "import json,sys; [json.load(open(f)) for f in sys.argv[1:]]" docker/grafana/dashboards/system-health.json docker/grafana/dashboards/logs-and-tracing.json
```

Checks that both dashboards are valid JSON.

## Tests

```powershell
cd ECBackend; php artisan test
```

Runs the whole Laravel suite: 240 tests.

```powershell
cd ECBackend; php artisan test --filter=V6
```

Runs only the requirement 6 feature tests: correlation id, secrets, metrics endpoint, alert webhook, versioned routes.

```powershell
cd ECBackend; php artisan test --filter=SensitiveDataProcessor
```

Runs the unit tests of the log masking processor.

```powershell
cd ECInventory; go test -race ./internal/logging ./internal/metrics ./internal/events/... ./internal/service ./internal/config
```

Runs the Go tests that need no network access. `-race` turns on the race detector.

```powershell
cd ECInventory; go test -race ./internal/transport/grpcapi
```

Runs the interceptor tests. It needs the gRPC modules, so it works only where `go mod download` can reach the proxy.

```powershell
cd ECWeb; npm ci; npm run typecheck; npm test; npm run build
```

Installs the locked dependencies, type checks, runs the 33 unit tests and builds the production bundle.

## API versions

```bash
curl -X POST http://localhost:8000/api/v5/async/auth/login -H "Content-Type: application/json" -d '{"email":"admin@example.com","password":"password"}'
```

Logs in through the v5 prefix. `v4`, `v5` and `v6` serve the same endpoints, in `sync` and `async` mode.

```bash
curl -X POST http://localhost:8000/api/v6/alerts/webhook -H "Authorization: Bearer $ALERT_WEBHOOK_TOKEN" -H "Content-Type: application/json" -d '{"alerts":[{"status":"firing","labels":{"alertname":"Manual","severity":"warning"}}]}'
```

Sends a hand-made alert to the webhook. It appears in the admin page and in the log, so it checks the delivery path without stopping anything.

## Postman

```text
ECBackend/postman/Requirement-5-v5.postman_collection.json
```

Import it in Postman. Paths use `/api/v5/{{mode}}`. Run `02. Login (admin)` and `03. Login (user)` first.

```text
ECBackend/postman/Requirement-6-v6.postman_collection.json
```

Import it in Postman. Paths use `/api/v6/{{mode}}`. Set the variable `alertToken` to `ALERT_WEBHOOK_TOKEN`, run the two logins, then the folder `Requirement 6 - Monitoring and observability`.
