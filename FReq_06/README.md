# FReq_06 - Requirement 6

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

[Repository](../README.md) · [Requirement 1](../FReq_01/README.md) · [Requirements 2 and 3](../FReq_02_03/README.md) · [Requirement 4](../FReq_04/README.md) · [Requirement 5](../FReq_05/README.md) · [Requirement 6](README.md) · [Documentation hub](../docs/README.md)

Part of the [ECommerce](../README.md) repository. The earlier requirements built a shop that runs as three copies behind a load balancer. This folder, requirement 6, makes that shop easy to watch. It answers four everyday questions: is everything up, is it fast, is it failing, and what exactly happened to this one request. For that it adds metrics, a dashboard that sets itself up, three alerts that reach the admin through the log, the admin page and optionally Gmail, logs in JSON that can be searched by one identifier per request, and a guarantee that passwords and tokens never reach the logs.

If you only want to see it working, go to [Quick Start](#quick-start) and then [The Four Proofs](#the-four-proofs). If you want to understand it first, read [monitoring.md](docs/monitoring.md), then [alerting.md](docs/alerting.md), then [logging-and-tracing.md](docs/logging-and-tracing.md).

[Documentation index](docs/README.md) · [Architecture](docs/architecture.md) · [Monitoring](docs/monitoring.md) · [Alerting](docs/alerting.md) · [Logging and tracing](docs/logging-and-tracing.md) · [Proofs](docs/proofs.md) · [Commands](docs/commands.md) · [Scaling](docs/scaling.md) · [Realtime](docs/realtime.md) · [Reliability](docs/reliability.md) · [Configuration](docs/configuration.md) · [Docker](docs/docker.md) · [Local set-up](docs/local-setup.md) · [Load testing](docs/load-testing.md) · [Testing](docs/testing.md) · [Security](docs/security.md) · [Compliance](docs/compliance.md) · [Troubleshooting](docs/troubleshooting.md) · [Verification status](docs/verification-status.md) · [Run log](docs/run-log.md)

**ملخص بالعربية.** يضيف هذا المجلد الطلب السادس: مراقبة النظام. كل نسخة Laravel وخدمة المخزون وRabbitMQ تُصدّر مقاييس إلى Prometheus، وتعرضها لوحة Grafana مُجهّزة تلقائياً بأربع لوحات (الطلبات لكل نسخة، زمن p95، أخطاء 5xx، حجم الطابور). ثلاثة تنبيهات (امتلاء الطابور، ارتفاع الأخطاء، سقوط خدمة) لكل عتبة سبب مكتوب، تصل عبر السجل ولوحة الأدمن، وعبر Gmail أو Telegram عند ضبطها في ملف `.env` فقط. السجلات بصيغة JSON ويمكن تتبّع أي طلب بمعرّف ارتباط واحد من nginx حتى العامل، وكلمات المرور والرموز لا تُكتب في السجلات. المسارات `/api/v5` و`/api/v6` موجودة، ومجموعتا Postman للطلبين الخامس والسادس في `ECBackend/postman`.

---

## Table of Contents

- [Requirement](#requirement)
- [Architecture of Observability](#architecture-of-observability)
- [The Three Alerts](#the-three-alerts)
- [Alert Delivery](#alert-delivery)
- [Logs and the Correlation Id](#logs-and-the-correlation-id)
- [The Four Proofs](#the-four-proofs)
- [Quick Start](#quick-start)
- [Addresses](#addresses)
- [API Versions and Postman](#api-versions-and-postman)
- [Repository Layout](#repository-layout)
- [Components](#components)
- [Demo Accounts](#demo-accounts)
- [How the Requirements Connect](#how-the-requirements-connect)
- [Verification Status](#verification-status)
- [Tech Stack](#tech-stack)
- [License](#license)

---

## Requirement

| Need | Solution | Details |
| --- | --- | --- |
| Metrics from every Laravel instance: requests, p95 latency, 5xx | `GET /metrics` on each instance, scraped every 5 seconds | [monitoring.md](docs/monitoring.md) |
| Metrics from the inventory service and RabbitMQ | Go exporter on port 9100, `rabbitmq_prometheus` plugin on 15692 | [monitoring.md](docs/monitoring.md#what-each-component-exports) |
| Grafana with four panels, provisioned automatically | Requests per instance, p95, 5xx errors, queue size | [monitoring.md](docs/monitoring.md#grafana-dashboard) |
| Three alerts with the reason for each threshold | Queue full, 5xx rate, service down | [alerting.md](docs/alerting.md) |
| Delivery by Gmail, the log or the admin dashboard | All three. Mailpit receives the mail by default, Gmail and Telegram are optional | [alerting.md](docs/alerting.md#delivery-channels) |
| Secrets only in `.env`, empty values harmless | Alertmanager configuration rendered at start | [alerting.md](docs/alerting.md#alertmanager-configuration) |
| JSON logs with level, message, order_id, user_id, correlation_id | Laravel and Go | [logging-and-tracing.md](docs/logging-and-tracing.md#log-format) |
| Loki and Alloy | Containers logs shipped and searchable | [logging-and-tracing.md](docs/logging-and-tracing.md#shipping-and-storage) |
| One correlation id across nginx, Laravel, gRPC, RabbitMQ | Middleware, metadata, event body, job properties | [logging-and-tracing.md](docs/logging-and-tracing.md#correlation-id) |
| Secrets never in logs, with an automated test | Monolog processor, PHPUnit test, proof 4 | [logging-and-tracing.md](docs/logging-and-tracing.md#secret-masking) |
| Three proofs | Load with dashboard, stop a service, trace one request | [proofs.md](docs/proofs.md) |
| Documentation and commands | Interlinked pages, one explanation per command | [docs/README.md](docs/README.md), [commands.md](docs/commands.md) |

---

## Architecture of Observability

```text
                          metrics (every 5s)                       logs (JSON)
 app1, app2, app3 ------ /metrics --+                containers ----> Alloy ----> Loki
 inventory-service ----- :9100 -----+--> Prometheus                                  |
 rabbitmq -------------- :15692 ----+       |  rules                                |
                                            v                                       v
                                      Alertmanager ---> Laravel webhook ---> log line ---> Grafana
                                            |                       +-----> admin feed ---> /admin/alerts
                                            +---> Gmail (critical), Telegram (optional)
```

nginx creates or validates `X-Correlation-Id` for every request, and the same id travels to Laravel, to the inventory service through gRPC metadata and to the workers through the queue.

---

## The Three Alerts

| Alert | Fires when | For | Reason for the threshold |
| --- | --- | --- | --- |
| `ServiceDown` | `up == 0` | 30 s | Prometheus scrapes every 5 s, so 30 s are six failed scrapes. A slow answer or a quick restart does not reach it |
| `HighServerErrorRate` | 5xx ratio above 5% and more than 0.05 requests per second | 1 m | The platform returns no 5xx in normal use, so 5% for a minute means customers fail. The rate guard keeps an idle instance quiet |
| `QueueBacklogGrowing` | more than 100 messages ready | 2 m | About one whole mail audit (51 orders, 102 mails) waiting at once, and not draining for two minutes means the workers are stuck |

The reasons are written in [`docker/prometheus/alerts.yml`](docker/prometheus/alerts.yml) next to each value and discussed in [alerting.md](docs/alerting.md#why-these-thresholds).

---

## Alert Delivery

| Channel | Needs a secret | Where |
| --- | --- | --- |
| Application log | No | Grafana panel `Alert log written by the application`, `docker compose logs app1` |
| Admin dashboard | No | `http://localhost:5173/admin/alerts` and the Grafana table `Alerts firing now` |
| Mailpit (default) | No | `http://localhost:8025`, critical and warning alerts, and order mails |
| Gmail | `ALERT_SMTP_HOST`, `ALERT_SMTP_USER`, `ALERT_SMTP_PASSWORD`, `ALERT_EMAIL_TO` in `.env` | Inbox, critical and warning alerts |
| Telegram | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` in `.env` | Chat |

The Gmail password is an app password created in the Google account, stored only in `.env`, which is never committed. The steps are in [alerting.md](docs/alerting.md#gmail-set-up).

---

## Logs and the Correlation Id

Every service writes one JSON object per line with `level`, `message`, `correlation_id` and, when they exist, `order_id` and `user_id`. In Grafana, the dashboard `ECommerce - Logs and one request` takes an id and lists the lines of every hop. A password or a token is replaced by `***REDACTED***` before the line is written. Details and the code map are in [logging-and-tracing.md](docs/logging-and-tracing.md).

---

## The Four Proofs

| Proof | Script | Shows |
| --- | --- | --- |
| 1 | `scripts/proof-1-load-and-dashboard` | The four panels moving under the k6 load |
| 2 | `scripts/proof-2-trigger-down-alert` | A stopped instance raising `ServiceDown` in the log, the feed and the mail |
| 3 | `scripts/proof-3-trace-one-request` | One order followed by one id through nginx, Laravel, inventory and the worker |
| 4 | `scripts/proof-4-no-secrets-in-logs` | No password and no token in any log line |

Each exists as `.sh` and `.ps1`. See [proofs.md](docs/proofs.md).

---

## Quick Start

```powershell
Copy-Item .env.example .env
```

Fill `APP_KEY`, `JWT_SECRET`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` as in [docker.md](docs/docker.md#start). Mail needs no value, since Mailpit starts with the stack. Optionally fill the Gmail or Telegram values. Then:

```powershell
docker compose up --build -d
```

Every command of this requirement, with an explanation, is in [commands.md](docs/commands.md).

---

## Addresses

| Address | Service |
| --- | --- |
| `http://localhost:5173` | React client, admin alerts at `/admin/alerts` |
| `http://localhost:8000` | Laravel API through nginx. `/metrics` is refused here on purpose and is reached by Prometheus inside the Docker network |
| `http://localhost:3000` | Grafana, home page is the system dashboard |
| `http://localhost:9090` | Prometheus |
| `http://localhost:9093` | Alertmanager |
| `http://localhost:3100` | Loki |
| `http://localhost:15672` | RabbitMQ management (guest, guest) |
| `http://localhost:8025` | Mailpit, the mailbox for order mails and alert mails |
| `ws://localhost:8080` | Reverb |

---

## API Versions and Postman

| Requirement | Routes | Postman collection |
| --- | --- | --- |
| 1. API and security | `/api/v1` | [FReq_02_03 collection](../FReq_02_03/ECBackend/postman/Requirement-1-v1.postman_collection.json) |
| 2. Communication between services | `/api/v2` | [FReq_02_03 collection](../FReq_02_03/ECBackend/postman/Requirement-2-v2.postman_collection.json) |
| 3. Performance and caching | `/api/v3` | [FReq_02_03 collection](../FReq_02_03/ECBackend/postman/Requirement-3-v3.postman_collection.json) |
| 4. Asynchronous queues and real-time | `/api/v4/sync`, `/api/v4/async` | [`Requirement-4-v4`](ECBackend/postman/Requirement-4-v4.postman_collection.json) |
| 5. Scalability and load distribution | `/api/v5/sync`, `/api/v5/async` | [`Requirement-5-v5`](ECBackend/postman/Requirement-5-v5.postman_collection.json) |
| 6. Monitoring and observability | `/api/v6/sync`, `/api/v6/async`, `/api/v6/alerts/webhook` | [`Requirement-6-v6`](ECBackend/postman/Requirement-6-v6.postman_collection.json) |

`v4`, `v5` and `v6` serve the same endpoints and response shapes in both processing modes. `v6` adds the alert webhook and the admin alert feed. The web client uses `/api/v6`.

---

## Repository Layout

```text
FReq_06/
├── ECBackend/            Laravel: v1 to v6, metrics, correlation id, masking, alert webhook and feed, Postman
├── ECInventory/          Go: gRPC inventory service, JSON logger, metrics exporter
├── ECWeb/                React web client with the admin dashboard and the alert page
├── proto/                The gRPC contract
├── loadtest/             k6 scenarios
├── scripts/              The four proofs, bash and PowerShell
├── docker/               nginx, prometheus, alertmanager, grafana, loki, alloy, rabbitmq
├── docs/                 Documentation of this requirement
├── LICENSE               MIT License
├── docker-compose.yml    The whole platform and its monitoring
└── .env.example          Development values, no secrets
```

---

## Components

| Component | Purpose | Guide |
| --- | --- | --- |
| [`ECBackend`](ECBackend) | Laravel API, metrics, alerts, logging | [README](ECBackend/README.md) |
| [`ECInventory`](ECInventory) | Go service that owns stock, now with JSON logs and metrics | [README](ECInventory/README.md) |
| [`ECWeb`](ECWeb) | React client | [README](ECWeb/README.md) |
| [`proto`](proto) | gRPC and event contracts | [README](proto/README.md) |
| [`loadtest`](loadtest) | k6 scenarios used by proof 1 | [README](loadtest/README.md) |
| [`docker`](docker) | Configuration of every infrastructure container | [docker.md](docs/docker.md) |
| [`docs`](docs) | Documentation | [index](docs/README.md) |

---

## Demo Accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.com` | `password` |
| User | `user@example.com` | `password` |

---

## How the Requirements Connect

- Requirement 4 produced the queues and events that the queue panel and the worker log lines observe.
- Requirement 5 produced the three instances, so every metric carries an `instance` label and one id is traced across several processes.
- The load tests of requirement 5 supply the traffic of proof 1, and their mail audit gives the queue threshold its unit.
- Requirement 6 changes no business endpoint. It observes the platform, and it adds one webhook and one admin feed.

See [compliance.md](docs/compliance.md) for the full matrix and [scaling.md](docs/scaling.md), [reliability.md](docs/reliability.md) for the earlier parts.

---

## Verification Status

| Area | Status |
| --- | --- |
| Laravel tests | 240 passing, 860 assertions |
| Go tests that need no network (logging, metrics, events, service, config) | Passing with the race detector |
| React type check, 33 tests, production build | Passing |
| Compose file, dashboards, provisioning, Alertmanager renderer | Resolved or parsed |
| Monitoring stack on Docker Desktop, 21 containers | Healthy, see [run-log.md](docs/run-log.md) |
| Proofs 1 to 4 | Passed on Docker: 500 requests spread 167, 167, 166, `ServiceDown` fired and resolved, one id traced through four services, no secret in the logs |
| Dashboard panels moving, queue alert, error-rate alert, `rabbitmq_queue_messages_ready` name | Not yet observed |
| `promtool`, `amtool`, `nginx -t` | Not executed |
| Gmail delivery | Not executed, needs the owner's app password |

The honest list, with the exact limits, is in [verification-status.md](docs/verification-status.md#requirement-6). The commands, the results and the defects found during the first run are in [run-log.md](docs/run-log.md).

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| API | Laravel 12, PHP 8.2+, `tymon/jwt-auth`, `spatie/laravel-permission`, Monolog |
| Inventory service | Go 1.24, gRPC, protobuf, MySQL, `amqp091-go` |
| Web client | React 18, TypeScript, Vite, TanStack Query, Vitest |
| Observability | Prometheus 2.55, Alertmanager 0.27, Grafana 11.3, Loki 3.2, Alloy 1.5 |
| Messaging and data | RabbitMQ 3.13, Laravel Reverb, MySQL 8, Redis 7 |
| Tooling | Docker Compose, PHPUnit, Go test, k6, Postman |

---

## License

This project is released under the [MIT License](../LICENSE).
