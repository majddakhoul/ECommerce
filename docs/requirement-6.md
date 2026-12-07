# Requirement 6: monitoring and observability

[Repository](../README.md) · [Documentation index](README.md) · [Environment setup](environment-setup.md) · [Environments](environments.md) · [Tools reference](tools-reference.md) · [Testing guide](testing-guide.md) · [Ideas and design](ideas-and-design.md) · [Requirement 1](requirement-1.md) · [Requirements 2 and 3](requirement-2-3.md) · [Requirement 4](requirement-4.md) · [Requirement 5](requirement-5.md) · [Requirement 6](requirement-6.md) · [Commands](commands.md) · [Results](results.md) · [Problems and solutions](problems-and-solutions.md) · [Troubleshooting](troubleshooting.md) · [Complete reference](complete-reference.md)

**ملخص بالعربية.** الطلب السادس يضيف مراقبة كاملة للنظام: مقاييس Prometheus ولوحة Grafana بأربع لوحات، وثلاثة تنبيهات لكل عتبة سبب مكتوب، وسجلات JSON مع معرّف ارتباط واحد لكل طلب، وإخفاء الأسرار من السجلات، وثلاثة براهين قابلة للتشغيل. التنبيهات تصل إلى السجل ولوحة الأدمن دائماً، وإلى Gmail أو Telegram عند ضبطها في `.env`.

Requirement 6 lives in [FReq_06](../FReq_06/README.md). The platform of [requirement 5](requirement-5.md) already runs as several copies, which makes it hard to know what each one is doing. This requirement adds the tools to watch it: numbers, charts, warnings and searchable logs. It does not change what the shop does. No business endpoint was touched.

## What it contains

| Item | Where | Documentation |
| --- | --- | --- |
| Metrics of the Laravel instances, the Go service and RabbitMQ | `GET /metrics`, port 9100, port 15692 | [monitoring.md](../FReq_06/docs/monitoring.md) |
| Provisioned Grafana dashboards, four required panels | [docker/grafana](../FReq_06/docker/grafana) | [monitoring.md](../FReq_06/docs/monitoring.md#grafana-dashboard) |
| Three alerts with the reason for every threshold | [alerts.yml](../FReq_06/docker/prometheus/alerts.yml) | [alerting.md](../FReq_06/docs/alerting.md) |
| Delivery through the log, the admin page, Gmail and Telegram | Alertmanager, webhook, feed | [alerting.md](../FReq_06/docs/alerting.md#delivery-channels) |
| JSON logs, Loki, Alloy, one correlation id, masked secrets | Laravel, Go, nginx, `docker/alloy`, `docker/loki` | [logging-and-tracing.md](../FReq_06/docs/logging-and-tracing.md) |
| Four proofs with scripts | [scripts](../FReq_06/scripts) | [proofs.md](../FReq_06/docs/proofs.md) |
| Routes `/api/v5` and `/api/v6`, Postman collections | `routes/api.php`, `ECBackend/postman` | [compliance.md](../FReq_06/docs/compliance.md#requirement-6-matrix) |

## Prerequisites

Git and Docker Desktop, see [environment-setup.md](environment-setup.md). Ports 3000, 3100, 5173, 8000, 8080, 9090, 9093, 15672 and 15692 must be free in addition to those of requirement 5.

## Run with Docker

From `FReq_06` in PowerShell.

```powershell
Copy-Item .env.example .env
```

Fill `APP_KEY`, `JWT_SECRET`, `REVERB_APP_KEY` and `REVERB_APP_SECRET`, see [docker.md](../FReq_06/docs/docker.md#start). Alert mail works without any further value: Mailpit starts with the stack, and every alert is mailed to it. Open `http://localhost:8025`. To send to a real Gmail inbox instead, set `ALERT_SMTP_HOST`, `ALERT_SMTP_REQUIRE_TLS`, `ALERT_SMTP_USER`, `ALERT_SMTP_PASSWORD` and `ALERT_EMAIL_TO` as in [alerting.md](../FReq_06/docs/alerting.md#gmail-set-up), with an app password created for this purpose.

```powershell
docker compose up --build -d
```

Open Grafana at `http://localhost:3000` and the admin alert page at `http://localhost:5173/admin/alerts`.

## Prove it

| Proof | Command from `FReq_06` | What to look at |
| --- | --- | --- |
| 1. Load and dashboard | `.\scripts\proof-1-load-and-dashboard.ps1` | Four panels moving |
| 2. Stop a service | `.\scripts\proof-2-trigger-down-alert.ps1` | `ServiceDown` in the admin page, the log and the mail |
| 3. Trace one request | `.\scripts\proof-3-trace-one-request.ps1` | One id in nginx, Laravel, inventory and the worker |
| 4. No secret in the logs | `.\scripts\proof-4-no-secrets-in-logs.ps1` | Zero hits for the password and the token |

Bash versions have the same names with `.sh`. Every command is explained in [commands.md](../FReq_06/docs/commands.md).

## Tests

```powershell
cd FReq_06\ECBackend
php artisan test
```

240 tests. The Go, React and static checks are in [testing.md](../FReq_06/docs/testing.md#requirement-6).

## Postman

Import [`Requirement-6-v6.postman_collection.json`](../FReq_06/ECBackend/postman/Requirement-6-v6.postman_collection.json) and [`Requirement-5-v5.postman_collection.json`](../FReq_06/ECBackend/postman/Requirement-5-v5.postman_collection.json) from `FReq_06/ECBackend/postman`. Set `alertToken` in the v6 collection to the value of `ALERT_WEBHOOK_TOKEN`.

## What is not shown

| Item | Status |
| --- | --- |
| The four dashboard panels moving, the queue alert, the error-rate alert | Not observed. The stack and the four proofs were run, see [run-log.md](../FReq_06/docs/run-log.md) and [verification-status.md](../FReq_06/docs/verification-status.md#requirement-6) |
| Delivery to a real Gmail inbox | Not run, it needs the owner's app password |
| `promtool`, `amtool`, `nginx -t` | Not run |
| Thresholds calibrated on production traffic | Not possible. They come from the load tests and are explained in [alerting.md](../FReq_06/docs/alerting.md#why-these-thresholds) |

## Continue

[results.md](results.md#requirement-6) gathers the results of the six requirements. Problems met are in [problems-and-solutions.md](problems-and-solutions.md#requirement-6).
