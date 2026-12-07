# Verification status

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

This file separates what was executed from what was only written, for requirements 4, 5 and 6, which share this code base. Requirement 6 is reported first, in its own section, because its status is different from the others. The code was first written and tested in a Linux container that could not install the RabbitMQ and Reverb packages, run Docker or reach a broker. The stack was then built and run by the author on Windows with Docker Desktop, and the results of those runs are recorded here. Every run was made once, the figures are not averages and they depend on that machine.

## Requirement 6

The code and the configuration of requirement 6 were written in a Linux container that had no Docker daemon, no APCu, no access to the Go module proxy and no PowerShell. Everything that can be checked without those was checked. The stack was later started on Docker Desktop for Windows and the four proofs were run, see [run-log.md](run-log.md). This section says which is which.

| Item | Status | Evidence |
| --- | --- | --- |
| Laravel test suite | Executed, passed | 240 tests, 860 assertions, `php vendor/bin/phpunit` |
| Requirement 5 sources with the new v5 route group | Executed, passed | 193 tests, 707 assertions, including `tests/Feature/V5/VersionedRoutesTest` |
| `/metrics` without APCu | Executed, passed | `MetricsEndpointTest`, memory store. The APCu store was not exercised because the extension is absent |
| Correlation id, masking, alert webhook, admin feed, v4 to v6 routes | Executed, passed | `tests/Feature/V6` and `tests/Unit` |
| Go packages `logging`, `metrics`, `events`, `events/rabbitmq`, `service`, `config` | Executed, passed | `go test -race` |
| Go package `transport/grpcapi` and `cmd/server` | Not executed | The gRPC module cannot be downloaded in the authoring environment. The code was reviewed and the tests were written, but not run here |
| Web client | Executed, passed | `npm run typecheck`, 33 tests, `npm run build` |
| `docker compose config` | Executed, passed | Resolves with a complete `.env` |
| Dashboards, Loki, Prometheus, Grafana provisioning files | Parsed | Valid JSON and YAML. Panel queries were not run against a live Prometheus |
| Alertmanager configuration renderer | Executed, passed | Output parsed as YAML for five combinations of variables: nothing set, Mailpit, Gmail with credentials, Gmail without credentials, Telegram only |
| Alert mail and order mail in Mailpit with the default `.env.example` | Configuration checked, not run on Docker | Proof 2 now counts the `ServiceDown` mails in Mailpit, see [run-log.md](run-log.md#alerts-and-order-mail-in-mailpit) |
| `docker compose up --build -d`, 21 containers | Executed, healthy | First build about 31 minutes, [run-log.md](run-log.md#start-the-stack) |
| Proof 1, load across three instances | Executed, passed | 500 requests, 167, 167 and 166, no failure |
| Proof 2, alert on a stopped service | Executed, passed | `ServiceDown` firing then resolved in the admin page |
| Proof 3, one id across services | Executed, passed | nginx, Laravel, Go and worker lines share the id |
| Proof 4, no secret in the logs | Executed, passed | Six control lines, zero with the password or the token |
| Trace panel of the logs dashboard | Defect found and corrected | The panel found its own queries. Correction not yet run on a live Grafana, [run-log.md](run-log.md#defects-found-while-running) |
| `promtool check rules`, `amtool check-config`, `nginx -t`, Alloy and Loki configuration validation | Not executed | The binaries could not be run in the authoring environment. Run them with [commands.md](commands.md#static-validation) |
| Grafana panels moving, queue alert, error-rate alert | Not observed | Take a screenshot during proof 1 and run the checks in [run-log.md](run-log.md#the-queue-alert) |
| Proof scripts, bash | Syntax checked, helpers tested | `bash -n`, and the Python helpers against sample Loki responses |
| Proof scripts, PowerShell | Executed, passed | Run on Windows, all four |
| Gmail delivery | Not executed | Needs the owner's app password in `.env` |
| RabbitMQ metric name `rabbitmq_queue_messages_ready` | Assumed, not yet confirmed | It is the documented name of the aggregated series of the `rabbitmq_prometheus` plugin. Confirm on `http://localhost:15692/metrics` |
| Postman collections v5 and v6 | JSON valid | Generated by script. Not run in Postman |

What to do first on a machine with Docker: follow [proofs.md](proofs.md) in order, then run the static validation commands. Anything that fails is a defect in this repository and should be fixed there, not worked around.


## Laravel

| Item | Status | Evidence |
| --- | --- | --- |
| Full test suite | Passed | 240 tests, 860 assertions, `php vendor/bin/phpunit`, PHP 8.3.6, after `composer install` from `composer.lock` with the platform requirements `ext-grpc`, `ext-pcntl` and `ext-sockets` ignored |
| Sync and async path registration, mode header | Passed | `ProcessingModeTest` |
| Mail queued in async and inline in sync, idempotency | Passed | `OrderProcessingTest` |
| Realtime events per mutation, nothing in sync, nothing on rollback | Passed | `RealtimeEventsTest` |
| Stock event validation, de-duplication, broadcast | Passed | `StockEventHandlerTest` |
| Private channel authorization | Passed | `BroadcastAuthTest` with a Pusher-signature test double |
| Atomic guard, concurrent mail and stock delivery, cart lock, `X-Served-By` | Passed | 12 tests in `tests/Feature/V5`, array cache. Two real processes were not run against each other in PHPUnit. The k6 runs below cover that |
| `laravel/reverb`, `php-amqplib`, `pusher-php-server`, `laravel-queue-rabbitmq` installed | Executed | `composer install` ran inside the Docker build from `composer.lock` |
| `messaging:topology` against a broker | Executed | Run by the `migrate` container. The queues `emails` and `broadcasts` are declared up front, after the workers were seen polling missing queues |
| `queue:work rabbitmq` against a broker | Executed | Three workers consumed the mail jobs of the order runs. 102 mails reached Mailpit through them |
| `reverb:start` | Started | The `reverb` container started. A browser connection and live delivery were not confirmed in a recorded run |
| `inventory:consume` against a broker | Started | The `consumer` container started. No stock event delivery was observed in a recorded run |
| `composer.lock` | Present | Generated on a development machine with `composer update`, after enabling `ext-sockets` |

## Go

| Item | Status | Evidence |
| --- | --- | --- |
| Event model, publisher, service publishing, config | Passed | `go test -race` on `internal/events`, `internal/events/rabbitmq`, `internal/service`, `internal/config` |
| AMQP adapter (`broker` package), gRPC interceptor and `main` | Built | Compiled inside the Docker build against the real libraries. The `inventory` container became healthy and logged `Ping` calls that returned `ok`, and the seeding that depends on it completed |
| `go.sum` | Present | Generated on a development machine with `go mod tidy` |

## React

| Item | Status | Evidence |
| --- | --- | --- |
| Type check | Passed | `npm run typecheck` with strict mode |
| Unit tests | Passed | 33 tests, `npm test`, including the alert tests of requirement 6 |
| Production build | Passed | `npm run build`, and again inside the Docker build of the `web` image |
| Pages render without console errors | Checked | Headless browser against a mocked API: shop, admin dashboard, admin orders, my orders |
| Against the real API, login, cart, checkout | Not run in a recorded session | The web container started and served on port 5173 |
| Echo connection, private channel authorization, live updates | Not run | Needs a confirmed Reverb session |
| Image upload on product create and update | Not run | Request built to match the API, not exercised |

## Run on a development machine

These were run on Windows with XAMPP, a local RabbitMQ and Node.js, outside Docker, before the Docker runs. They are reported as observed.

| Item | Observation |
| --- | --- |
| `composer update`, `npm install`, `go mod tidy` | Completed. `composer.lock`, `package-lock.json` and `go.sum` exist |
| Laravel API, Go gRPC service and the order flow | Worked through the web client |
| Reverb start and browser connection | Refused at first with `Origin not allowed` because the allowed origins contained a scheme and a port. Fixed with host names only, see [realtime.md](realtime.md#allowed-origins) |
| Live updates between an administrator window and a customer window | Not confirmed after the origin fix |

## Requirement 5

| Item | Status | Evidence |
| --- | --- | --- |
| `docker-compose.yml` starts the stack | Executed | `docker compose up --build` on a Windows machine. All services healthy, `migrate` exited with code 0. The first build is slow because the `grpc` PHP extension is compiled |
| `docker/nginx/nginx.conf` | Executed | nginx started and became healthy. The `resolve` parameter in `upstream` was confirmed in the nginx release notes (open source since 1.27.3) |
| `nginx:1.30.2-alpine` tag | Executed | Pulled and running |
| Three instances, three workers, `migrate` ordering | Executed | `docker compose ps` shows `app1` to `app3` healthy and `worker1` to `worker3` up, `migrate` ran once before them |
| Distribution of 500 requests over 2 minutes | Executed | 167, 167, 167, 0 failed requests of 502, p95 55.2 ms, see [load-testing.md](load-testing.md#results-observed) |
| Distribution of 51 orders over 30 seconds | Executed | 17, 17, 17, 51 of 51 orders created |
| Failover with one instance stopped | Executed | `app2` stopped for 40 seconds. 197, 104, 198 and 1 request without an instance header. Thresholds passed |
| Sync against async response time | Executed | `orders.js` once per mode: median 490 ms against 303 ms, p95 604 ms against 402 ms, see [load-testing.md](load-testing.md#results-observed) |
| Cart consistency across instances | Executed | `cart.js`: 400 reads over the three instances, 0 mismatches. Also tested at code level by `CartConcurrencyTest` |
| No duplicate mail under three workers | Executed | `mail.js` after 51 orders with `MAIL_MAILER=smtp` and Mailpit: 102 messages, 102 distinct, 0 duplicated. Also tested at code level by `ConcurrentDeliveryTest` and `OnceGuardTest` |
| k6 scripts | Executed | `scale.js`, `cart.js`, `failover.ps1` and `mail.js` ran in `grafana/k6:0.54.0` |
| Postman collections | JSON valid | Generated by script. Not run in Postman |
| Redis restart keeps the data | Not executed | |
| A second Docker host | Not executed | |
| Delivery to a real mailbox | Not executed | The audit used Mailpit, a local SMTP catcher |

Items marked Executed were run once. The figures depend on the machine. Items still open: the Redis restart check, the runs on a second Docker host, the Postman runs, and the confirmation of live updates between two browsers.

## Requirement 4 behaviours still to be shown on a running stack

| Behaviour | How to show it |
| --- | --- |
| A stopped worker loses no mail | [Runbook 1](reliability.md#runbook-1-a-stopped-worker-loses-nothing) |
| A killed worker returns the message | [Runbook 2](reliability.md#runbook-2-a-killed-worker-returns-the-message) |
| Retries and the failed queue | [Runbook 3](reliability.md#runbook-3-retries-and-the-failed-queue) |
| Dead letter queue for stock events | [Runbook 4](reliability.md#runbook-4-a-poisoned-stock-event-reaches-the-dead-letter-queue) |
| Duplicate suppression | [Runbook 5](reliability.md#runbook-5-duplicates-are-ignored) |
| Broker outage | [Runbook 6](reliability.md#runbook-6-an-unavailable-broker) |
| Sync versus async response time | Executed once, see [load-testing.md](load-testing.md#results-observed) |
| Live updates between two browsers | [Manual checks](testing.md#manual-checks) |

All results of the six requirements are gathered in the repository page [results](../../docs/results.md).
