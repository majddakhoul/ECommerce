# Monitoring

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

**ملخص بالعربية.** يشرح هذا الملف كيف نعرف أن النظام بخير: كل جزء يُصدّر أرقاماً عن نفسه، وPrometheus يجمعها كل خمس ثوانٍ، وGrafana يعرضها في لوحة واحدة جاهزة بلا إعداد يدوي.

Running three copies of an application plus workers and a stock service is easy until something goes wrong. Then the first question is always the same: which part is unhappy? This page explains how the platform answers that question with numbers. The next page, [alerting.md](alerting.md), explains how those numbers turn into warnings. The logs, which tell you what happened rather than how much, are in [logging-and-tracing.md](logging-and-tracing.md).

## Contents

- [The idea in a few lines](#the-idea-in-a-few-lines)
- [What each component exports](#what-each-component-exports)
- [Prometheus](#prometheus)
- [Grafana dashboard](#grafana-dashboard)
- [Useful queries](#useful-queries)
- [Why it was built this way](#why-it-was-built-this-way)
- [Where to go next](#where-to-go-next)

## The idea in a few lines

Every part of the platform keeps a few counters about itself, such as how many requests it served and how long they took. A program called Prometheus visits each part every five seconds, reads those counters and stores them. Grafana then draws them as charts. Nobody has to click anything to set this up. The containers start, Prometheus finds them, and the dashboard is already there.

```text
app1, app2, app3 ---- /metrics ----+
inventory-service --- :9100 -------+--> Prometheus (reads every 5 s) --> Grafana
rabbitmq (plugin) --- :15692 ------+          |
alertmanager, prometheus ----------+          +--> alert rules --> Alertmanager (see alerting.md)
```

## What each component exports

| Component | Where the numbers are | What they say |
| --- | --- | --- |
| Each Laravel instance (`app1`, `app2`, `app3`) | `GET /metrics` on the instance | `ecommerce_http_requests_total` counts requests, `ecommerce_http_request_duration_seconds` records how long they took, `ecommerce_http_server_errors_total` counts answers in the 5xx family |
| The Go inventory service | port 9100 | `ecommerce_inventory_rpc_requests_total`, `ecommerce_inventory_rpc_errors_total` and `ecommerce_inventory_rpc_duration_seconds` for every gRPC call |
| RabbitMQ | port 15692, from the `rabbitmq_prometheus` plugin | How many messages are waiting in each queue, for example `rabbitmq_queue_messages_ready` |
| Prometheus and Alertmanager | their own `/metrics` | Whether they are alive, so a broken monitor does not go unnoticed |

Every Laravel series carries the labels `instance`, `method` and `route`, and the request counter also carries `status`. The route is the pattern, such as `orders/{order}`, and not the real address, so order 15 and order 16 share one series and the number of series stays small.

nginx answers 404 for `/metrics` on port 8000 on purpose, because the numbers are for Prometheus and not for visitors. Prometheus reaches each instance directly inside the Docker network. If you want to read the raw text yourself:

```powershell
docker compose exec prometheus wget -qO- http://app1:8000/metrics
```

Behind the scenes the counters live in a small store. In the containers the store uses APCu, which all PHP workers of one instance share. On a plain development machine without APCu, a simple in-memory store takes over so `/metrics` still answers instead of failing. The story of that fix is in [problems-and-solutions.md](../../docs/problems-and-solutions.md).

## Prometheus

The settings are in [`docker/prometheus/prometheus.yml`](../docker/prometheus/prometheus.yml). It reads every target every 5 seconds and checks its rules every 5 seconds. Five seconds is short enough for the dashboard to feel alive and long enough not to bother the instances. It also makes the first alert easy to reason about: 30 seconds of silence is exactly six missed visits.

There is one job per component: `ecommerce-app1`, `ecommerce-app2`, `ecommerce-app3`, `inventory-service`, `rabbitmq`, `alertmanager` and `prometheus`. The `instance` label is set by hand, so charts say `app2` and not an address. The alert rules are in [`alerts.yml`](../docker/prometheus/alerts.yml) and are explained in [alerting.md](alerting.md). Prometheus is on `http://localhost:9090`.

## Grafana dashboard

Grafana is on `http://localhost:3000`. The sign-in is the value of `GRAFANA_ADMIN_USER` and `GRAFANA_ADMIN_PASSWORD` in `.env`, and both are `admin` in `.env.example`. The data sources and dashboards are loaded from files, so a fresh `docker compose up` always shows the same screen. The first dashboard opens by itself as the home page.

The dashboard is called `ECommerce - Is the system OK?` (uid `ecommerce-system-health`, file [`system-health.json`](../docker/grafana/dashboards/system-health.json)). The top row answers the question in its title with four big numbers: targets up, targets down, alerts firing and messages waiting in RabbitMQ. Below them are the four charts that matter most.

| Panel | What it shows |
| --- | --- |
| Requests per instance | How the work is split between `app1`, `app2` and `app3` |
| p95 response time | The time that 95 out of 100 requests beat. It shows the slow tail that users feel, which an average hides |
| 5xx errors | Server-side failures per instance. In normal use this line sits on zero |
| Queue size | Messages waiting in RabbitMQ. It should rise during a burst and fall back |

Two more panels sit at the bottom: a table of the alerts that are firing right now, and a live feed of the lines that Laravel wrote when Alertmanager called it. They are the dashboard side of [alert delivery](alerting.md#delivery-channels).

A second dashboard, `ECommerce - Logs and one request` (uid `ecommerce-logs-trace`), is for following a single request through the logs. It is described in [logging-and-tracing.md](logging-and-tracing.md#tracing-one-request).

## Useful queries

You can paste these in the Prometheus page at `http://localhost:9090` or in the Grafana explorer.

| Question | Query |
| --- | --- |
| Is anything down? | `count(up == 0)` |
| Who is serving traffic? | `sum by (instance) (rate(ecommerce_http_requests_total[1m]))` |
| What share of requests fail? | `sum by (instance) (rate(ecommerce_http_server_errors_total[2m])) / sum by (instance) (rate(ecommerce_http_requests_total[2m]))` |
| How many messages are waiting? | `sum(rabbitmq_queue_messages_ready)` |
| Is the inventory service failing? | `sum(rate(ecommerce_inventory_rpc_errors_total[1m]))` |

The same questions are asked in the Postman collection [Requirement-6-v6](../ECBackend/postman/Requirement-6-v6.postman_collection.json), folder `Requirement 6 - Monitoring and observability`.

## Why it was built this way

- **Small exporters written by hand.** The set of numbers is short and fixed, the text format is simple, and code that belongs to the project is easy to test. `PrometheusMetricsTest` checks the output.
- **A histogram for time, not an average.** One slow request in twenty barely moves an average, but it ruins the afternoon of the person who made it.
- **Everything loaded from files.** The dashboard can be reviewed in git and rebuilt on any machine, instead of living only in somebody's browser.
- **One question, one screen.** The top row is green or red. The detail is underneath for whoever wants it.

## Where to go next

[alerting.md](alerting.md) for the warnings built on these numbers. [proofs.md](proofs.md) for the load run that makes these charts move. [configuration.md](configuration.md#monitoring-requirement-6) for every variable. [docker.md](docker.md#monitoring-stack) for the containers. [verification-status.md](verification-status.md#requirement-6) for what has really been run.
