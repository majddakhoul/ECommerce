# Proofs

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

**ملخص بالعربية.** يجمع هذا الملف أربعة براهين قابلة للتشغيل: حمل مع لوحة تتحرك، إيقاف خدمة فيصل التنبيه، تتبّع طلب واحد بمعرّف واحد، وإثبات أن الأسرار لا تظهر في السجلات. لكل برهان سكربت bash وسكربت PowerShell.

Saying that a system is observable is easy. This page shows how to prove it, in four short demonstrations. Each one has a script in [`scripts`](../scripts), written twice with the same behaviour: `.sh` for bash and `.ps1` for PowerShell. Every command is explained in [commands.md](commands.md). What has actually been run so far, and what has not, is stated honestly in [verification-status.md](verification-status.md#requirement-6).

## Contents

- [Before you start](#before-you-start)
- [Proof 1: load with the dashboard](#proof-1-load-with-the-dashboard)
- [Proof 2: stop a service and see the alert](#proof-2-stop-a-service-and-see-the-alert)
- [Proof 3: trace one request by one id](#proof-3-trace-one-request-by-one-id)
- [Proof 4: no secret reaches the logs](#proof-4-no-secret-reaches-the-logs)
- [At a glance](#at-a-glance)

## Before you start

From the folder `FReq_06`:

```powershell
Copy-Item .env.example .env
docker compose up --build -d
```

Fill the four required secrets first, as in [docker.md](docker.md#start). Wait until `docker compose ps` shows the services healthy. Then open `http://localhost:3000` and check two things: the dashboard `ECommerce - Is the system OK?` is the home page, and every target in the top row is up.

## Proof 1: load with the dashboard

**What it shows.** When the system is busy, the dashboard moves, and when the work is done it calms down again.

**How.** Run `scripts/proof-1-load-and-dashboard.sh` (or `.ps1`). It prints the dashboard address and starts the k6 scenario `scale.js`, which sends 500 requests over 120 seconds through nginx.

**What to watch.** Requests per instance should climb on all three instances, the p95 line should stay flat, the 5xx line should stay at zero, and the queue size should rise and then drain back to zero.

**It worked when** the k6 thresholds pass and the four panels behaved like that.

## Proof 2: stop a service and see the alert

**What it shows.** Stopping a service raises `ServiceDown`, and the alert reaches the log, the admin page and, if you configured it, your Gmail inbox.

**How.** Run `scripts/proof-2-trigger-down-alert.sh` (or `.ps1`). It signs in as the admin, stops `app2`, checks the admin list every 5 seconds, and then prints what Prometheus, Alertmanager, the admin list and Loki each know. Finally it starts `app2` again and waits for the alert to resolve. You can change the target with `TARGET` (default `app2`) and the patience with `WAIT_SECONDS` (default 150).

**Timing.** The rule needs 30 seconds and Alertmanager may hold the message up to 10 more, so the alert normally appears in under a minute. The script waits 150 seconds to be safe.

**It worked when** the script prints `PASS: ServiceDown for app2 reached the admin feed and the log`. If Gmail is configured, a mail arrives too, see [alerting.md](alerting.md#gmail-set-up).

## Proof 3: trace one request by one id

**What it shows.** One identifier appears in nginx, the Laravel instance, the inventory service and the queue worker for the same order.

**How.** Run `scripts/proof-3-trace-one-request.sh` (or `.ps1`). It signs in, picks a product that is in stock, places one order with the header `X-Correlation-Id: proof-<time>-<random>`, waits for the worker and for Alloy, asks Loki for every line with that id and prints them in order. It also prints the address of the Grafana dashboard with the id already filled in.

**It worked when** `found` is printed for `nginx`, `app`, `inventory-service` and `worker`, and the last line says `PASS`.

## Proof 4: no secret reaches the logs

**What it shows.** A password and a token that were really used never appear in any log line.

**How.** Run `scripts/proof-4-no-secrets-in-logs.sh` (or `.ps1`). It registers a user with a password nobody else uses, signs in, uses the token once, and then searches Loki for the password, for the token and, as a control, for the identifier of these three requests.

**It worked when** the control finds lines and the password and token searches find none. If the control finds nothing, the script says `INCONCLUSIVE` and stops with code 2, because an empty search proves nothing when logs are not arriving at all. The automated version of this check is `SecretsNeverReachTheLogsTest` in PHPUnit.

## At a glance

| Proof | What it demonstrates | Evidence |
| --- | --- | --- |
| 1 | The dashboard under load | Script and a look at the four panels |
| 2 | An alert for a stopped service | Script, admin list, log, optional mail |
| 3 | One request followed by one id | Script and the Grafana dashboard |
| 4 | Secrets are never logged | Script and the PHPUnit test |

Related pages: [monitoring.md](monitoring.md), [alerting.md](alerting.md), [logging-and-tracing.md](logging-and-tracing.md), [load-testing.md](load-testing.md) and [troubleshooting.md](troubleshooting.md).
