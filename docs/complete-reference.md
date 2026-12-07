# Complete reference: operations, commands and results

[Repository](../README.md) · [Documentation index](README.md) · [Ideas and design](ideas-and-design.md) · [Environment setup](environment-setup.md) · [Environments](environments.md) · [Tools reference](tools-reference.md) · [Testing guide](testing-guide.md) · [Requirement 1](requirement-1.md) · [Requirements 2 and 3](requirement-2-3.md) · [Requirement 4](requirement-4.md) · [Requirement 5](requirement-5.md) · [Requirement 6](requirement-6.md) · [Project guide](project-guide.md) · [Commands](commands.md) · [Results](results.md) · [Problems and solutions](problems-and-solutions.md) · [Troubleshooting](troubleshooting.md) · [Complete reference](complete-reference.md)

**ملخص بالعربية.** هذه الصفحة تجمع في مكان واحد كل ما عملناه في المشروع: العمليات التي نُفّذت في كل متطلب، والأوامر التي شغّلناها، والنتائج التي ظهرت فعلاً. الأرقام منقولة من صفحات النتائج وسجل التشغيل، وما لم يُجرَّب مذكور صراحةً. للتفاصيل الأعمق يقود كل قسم إلى الصفحة المختصة.

This page is the single place where the operations, the commands and the results of the whole project meet. It does not replace the detailed pages. It tells you what was done, how to repeat it and what came out, and it links to the page that holds the evidence. Numbers are copied from [results.md](results.md) and from the [run log of requirement 6](../FReq_06/docs/run-log.md). An item that was never run is marked as such.

## Contents

- [How to read this page](#how-to-read-this-page)
- [The six requirements at a glance](#the-six-requirements-at-a-glance)
- [Requirement 6 in full](#requirement-6-in-full)
- [Requirements 1 to 5 in brief](#requirements-1-to-5-in-brief)
- [Where everything lives](#where-everything-lives)
- [Repeat everything from a clean machine](#repeat-everything-from-a-clean-machine)

## How to read this page

| Word | Meaning |
| --- | --- |
| Operation | A piece of work that was done on the code, the configuration or the infrastructure |
| Command | What is typed to repeat or check the operation. Commands are for PowerShell, from the folder named next to them |
| Result | A number or an observation from a run that was executed. Anything else is marked as not run |

## The six requirements at a glance

| # | Requirement | Folder | Main operations | Evidence | Detail |
| --- | --- | --- | --- | --- | --- |
| 1 | API design and security | `FReq_01` | Layered Laravel API, JWT, roles, lockout, atomic stock decrease, Flutter app | 107 test methods, 41 Postman requests | [requirement-1.md](requirement-1.md) |
| 2 | Inventory as a service | `FReq_02_03` | Go gRPC service, own database, idempotent reservations, `409` against `503` | Race run: 1 order created, 9 conflicts, 0 unexpected | [requirement-2-3.md](requirement-2-3.md) |
| 3 | Performance and caching | `FReq_02_03` | Cache with invalidation, `ETag`, FULLTEXT index, eager loading | Search 120.5 ms to 2.7 ms, orders 31 queries to 3 | [requirement-2-3.md](requirement-2-3.md) |
| 4 | Queues and live updates | `FReq_04` | RabbitMQ jobs, retries, dead letters, Reverb, React client | 175 Laravel tests, 27 React tests | [requirement-4.md](requirement-4.md) |
| 5 | Scaling | `FReq_05` | Three instances behind nginx, Redis, `OnceGuard`, cart lock | Distribution 167 / 167 / 167, 102 mails with 0 duplicated | [requirement-5.md](requirement-5.md) |
| 6 | Monitoring and observability | `FReq_06` | Metrics, Grafana, three alerts, JSON logs, correlation id, secret masking, Mailpit | 240 tests, four proofs passed on Docker | [requirement-6.md](requirement-6.md) |

## Requirement 6 in full

This is the requirement that was audited, completed and run in this work. The requirement document asks for a dashboard that answers "is the system fine", alerts with a reason for each threshold, searchable logs, one identifier that follows a request, and logs that never contain a secret. The mapping of each point to its implementation is in [compliance.md](../FReq_06/docs/compliance.md).

### Operations

| # | Operation | Where |
| --- | --- | --- |
| 1 | Hand-written Prometheus exporters in Laravel (`/metrics`) with a store that uses APCu or memory | `ECBackend/app/Support/Metrics`, [monitoring.md](../FReq_06/docs/monitoring.md) |
| 2 | A metrics exporter in the Go service on port 9100 and gRPC interceptors | `ECInventory/internal/metrics`, `internal/transport/grpcapi` |
| 3 | RabbitMQ metrics through the `rabbitmq_prometheus` plugin on port 15692 | `docker/rabbitmq/enabled_plugins` |
| 4 | Prometheus with a 5 second scrape and rule evaluation, one job per component | `docker/prometheus/prometheus.yml` |
| 5 | Grafana provisioned from files: datasources, the dashboard `Is the system OK?` with four panels, and the logs and tracing dashboard | `docker/grafana`, [monitoring.md](../FReq_06/docs/monitoring.md#grafana-dashboard) |
| 6 | Three alert rules, each with `reason_for_threshold` | `docker/prometheus/alerts.yml`, [alerting.md](../FReq_06/docs/alerting.md) |
| 7 | Alertmanager whose configuration is rendered at start from `.env`, with a receiver only when its values are complete | `docker/alertmanager/render-config.sh` |
| 8 | A webhook in Laravel that writes alert log lines and an admin feed, with a Bearer token | `POST /api/v6/alerts/webhook`, `GET` and `DELETE /api/v6/{mode}/admin/alerts` |
| 9 | An admin Alerts page in the React client that refreshes every 5 seconds | `ECWeb`, `/admin/alerts` |
| 10 | JSON logs in Laravel, Go and nginx with the same field names | [logging-and-tracing.md](../FReq_06/docs/logging-and-tracing.md#log-format) |
| 11 | Loki and Alloy, with `level` as a label and `correlation_id` as structured metadata | `docker/alloy/config.alloy`, `docker/loki` |
| 12 | A correlation id created at nginx and carried through Laravel, gRPC, the event body and queued jobs | [logging-and-tracing.md](../FReq_06/docs/logging-and-tracing.md#correlation-id) |
| 13 | Secret masking with `SensitiveDataProcessor` and an automated test | `ECBackend/app/Logging` |
| 14 | Mailpit as the default mailbox for alert mail and order mail | `docker-compose.yml`, [alerting.md](../FReq_06/docs/alerting.md#mailpit-set-up-default) |
| 15 | Four proof scripts, each as `.sh` and `.ps1` | `scripts/`, [proofs.md](../FReq_06/docs/proofs.md) |
| 16 | Routes for `v5` and `v6`, and Postman collections for both | `routes/api.php`, `ECBackend/postman` |

### The three alerts

| Alert | Condition | For | Level | Reason for the threshold |
| --- | --- | --- | --- | --- |
| `ServiceDown` | `up == 0` | 30 s | critical | Six missed visits at 5 seconds each, so a restart never triggers it and a stopped service always does |
| `HighServerErrorRate` | More than 5% 5xx and more than 0.05 requests per second | 1 min | critical | The platform should return no 5xx. The rate condition stops one error on an idle instance from ringing |
| `QueueBacklogGrowing` | `sum(rabbitmq_queue_messages_ready) > 100` | 2 min | warning | About one full mail audit (102 mails) waiting at once. Two minutes without draining means stuck workers, not a burst |

### Commands

All from `FReq_06`, in PowerShell.

| Phase | Command | What it does |
| --- | --- | --- |
| Secrets | `docker run --rm php:8.3-cli php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"` | Makes one random value. Run it for `APP_KEY`, `JWT_SECRET`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` |
| Setup | `Copy-Item .env.example .env` | Creates the environment file. It is never committed |
| Start | `docker compose up --build -d` | Builds and starts 21 containers. The first build took about 31 minutes |
| Status | `docker compose ps -a` | Shows every container and its health |
| Scripts | `Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass` | Allows the proof scripts in this window |
| Proof 1 | `.\scripts\proof-1-load-and-dashboard.ps1` | Sends 500 requests and prints how the three instances shared them |
| Proof 2 | `.\scripts\proof-2-trigger-down-alert.ps1` | Stops `app2`, waits for `ServiceDown`, counts the mails in Mailpit, starts `app2` and waits for the resolve |
| Proof 3 | `.\scripts\proof-3-trace-one-request.ps1` | Places an order with a chosen id and lists every log line that carries it |
| Proof 4 | `.\scripts\proof-4-no-secrets-in-logs.ps1` | Logs in, then searches Loki for the password and the token |
| Mail | `docker compose logs alertmanager --tail 5` | Must list `email` among the channels |
| Mailbox | Open `http://localhost:8025` | Mailpit shows alert mails and order mails. Port 1025 is SMTP and is not a web page |
| Queue alert | `docker compose stop worker1 worker2 worker3 consumer`, then `docker compose --profile tools run --rm k6 run /scripts/orders.js` | Fills RabbitMQ so that `QueueBacklogGrowing` can fire. Start the workers again with `docker compose start worker1 worker2 worker3 consumer` |
| Queue size | `docker compose exec rabbitmq rabbitmqctl list_queues name messages_ready` | Shows the waiting messages of each queue |
| Metric name | `curl.exe -s http://localhost:15692/metrics \| Select-String "rabbitmq_queue_messages_ready"` | Confirms the series that the third alert depends on |
| Dashboard | `docker compose restart grafana` | Loads a changed dashboard file |
| Config | `docker compose up -d --force-recreate alertmanager` | Renders the Alertmanager configuration again after a change in `.env` |
| Check `.env` | `docker compose config \| Select-String "ALERT_SMTP\|ALERT_EMAIL\|MAIL_MAILER"` | Shows the values that the containers will receive |
| Clean | `docker compose down`, or `docker compose down -v` | Removes the containers, or the containers and the data |
| Validate | `docker run --rm --entrypoint promtool -v ${PWD}/docker/prometheus:/etc/prometheus prom/prometheus:v2.55.1 check rules /etc/prometheus/alerts.yml` | Checks the alert rules. Not run yet |
| Tests | `php vendor/bin/phpunit` in `ECBackend` | Runs the Laravel suite |

More commands are in [commands.md](commands.md#monitoring-and-proofs) and in [FReq_06/docs/commands.md](../FReq_06/docs/commands.md).

### Results

| Item | Result | Source |
| --- | --- | --- |
| Laravel suite | 240 tests, 860 assertions, passing | [verification-status.md](../FReq_06/docs/verification-status.md#requirement-6) |
| Requirement 5 sources with the v5 routes | 193 tests, 707 assertions, passing | the same page |
| Go packages without network | Passing with the race detector | the same page |
| Web client | Type check, 33 tests, production build, passing | the same page |
| Stack on Docker Desktop for Windows | 21 containers, all healthy | [run-log.md](../FReq_06/docs/run-log.md#start-the-stack) |
| Proof 1, load | 500 requests, 167, 167 and 166 over `app1`, `app2`, `app3`, none failed | [run-log.md](../FReq_06/docs/run-log.md#the-four-proofs) |
| Proof 2, alert | `ServiceDown` firing at 10:18 PM and resolved at 10:19 PM in the admin page | the same page |
| Proof 3, trace | One correlation id in the lines of nginx, Laravel, Go and the worker | the same page |
| Proof 4, secrets | Six control lines found, zero lines with the password, zero with the token | the same page |
| Alert mail and order mail in Mailpit with the new defaults | Configuration checked, not yet seen arriving | [run-log.md](../FReq_06/docs/run-log.md#alerts-and-order-mail-in-mailpit) |
| Dashboard panels moving during proof 1, queue alert, error-rate alert | Not observed | [run-log.md](../FReq_06/docs/run-log.md#what-is-still-open) |
| `promtool`, `amtool`, `nginx -t`, Gmail | Not run | the same page |

### Problems found and how they were solved

| Problem | Solution | Detail |
| --- | --- | --- |
| `/metrics` failed without APCu | A store interface with an APCu and a memory implementation | [problems-and-solutions.md](problems-and-solutions.md#requirement-6) |
| Alert labels were lost in the webhook | The controller reads the original `alerts` input | the same page |
| A single 5xx on an idle instance rang the alert | A second condition on the request rate | the same page |
| Alertmanager refused blank credentials | The configuration is rendered at start and a receiver exists only when complete | the same page |
| A leaked Gmail app password | Revoke it, keep the new one only in `.env` | the same page |
| A forged correlation header | Only `^[A-Za-z0-9._:-]{8,64}$` is accepted | the same page |
| The trace panel grew by five lines at every refresh | Its query excludes the monitoring services, which log the query itself | [run-log.md](../FReq_06/docs/run-log.md#defects-found-while-running) |
| Proof 2 looked failed | The alert had already resolved. The admin page history is the evidence | the same page |
| Docker command failed with a pipe error | Docker Desktop was not running | [troubleshooting.md](../FReq_06/docs/troubleshooting.md#requirement-6) |
| No mail in Mailpit | An older `.env`, `MAIL_MAILER=log`, Mailpit behind a profile and a receiver that demanded credentials | [run-log.md](../FReq_06/docs/run-log.md#alerts-and-order-mail-in-mailpit) |
| `http://localhost:1025` shows `ERR_INVALID_HTTP_RESPONSE` | Port 1025 speaks SMTP. The web page of Mailpit is `http://localhost:8025` | [troubleshooting.md](../FReq_06/docs/troubleshooting.md#requirement-6) |

## Requirements 1 to 5 in brief

Each of these has its own page with every command and every number. This section keeps the operations and the headline results together.

### Requirement 1: API design and security

| Operation | Command | Result |
| --- | --- | --- |
| A layered API with JWT, two roles and a lockout after five wrong passwords | `docker compose up --build` in `FReq_01/ECBackend`, then `http://localhost:8000` | 107 test methods in seven classes |
| Stock decreases with one SQL statement that checks and subtracts together | `php artisan test` | No overselling in the tests |
| A Flutter client that uses every endpoint | Import the collection in `FReq_01/ECBackend/postman` | 41 Postman requests |

Detail: [requirement-1.md](requirement-1.md).

### Requirements 2 and 3: inventory service and performance

| Operation | Command | Result |
| --- | --- | --- |
| Inventory moved to a Go gRPC service with its own database | `docker compose up --build` in `FReq_02_03` | 148 Laravel tests, Go integration tests passed |
| Idempotent reservations and release | k6 `race.js` | 1 order created, 9 conflicts, 0 unexpected, `409` for not enough stock, `503` when the service is down |
| Cache with invalidation, `ETag`, FULLTEXT index, eager loading | k6 `compare.js`, `consistency.js` | Search 120.5 ms to 2.7 ms, orders 31 queries to 3, stale reads 49 without invalidation and 0 with it |

The cache did not lower the tail latency on the test machine, and the report says so. Detail: [requirement-2-3.md](requirement-2-3.md), [results.md](results.md#requirements-2-and-3).

### Requirement 4: queues and live updates

| Operation | Command | Result |
| --- | --- | --- |
| `sync` and `async` paths, retries with growing delays, dead letters | `docker compose up --build` in `FReq_04`, then Postman `/api/v4/sync` and `/api/v4/async` | 175 Laravel tests, 27 React tests |
| Reverb channels, private ones authorised by JWT | Two browsers, one admin and one user | Live updates observed on a development machine |
| Comparison of the two paths | k6 `orders.js` | Median 490 ms for `sync` against 303 ms for `async` |

Detail: [requirement-4.md](requirement-4.md), [results.md](results.md#requirement-4).

### Requirement 5: scaling

| Operation | Command | Result |
| --- | --- | --- |
| Three instances behind nginx with `least_conn` | `docker compose up --build` in `FReq_05` | All services healthy |
| Distribution proof | `docker compose --profile tools run --rm k6 run /scripts/scale.js` | 167 / 167 / 167 of 501 reads |
| Failover | `.\loadtest\failover.ps1` | `app2` served 104 requests while stopped for about 40 seconds, 1 failed of 501 |
| Cart consistency under three instances | `cart.js` | `cart_mismatch` 0, 450 checks passed |
| No duplicate mail with three workers | `mail.js` with Mailpit | 51 orders, 102 messages, 0 duplicated |

Detail: [requirement-5.md](requirement-5.md), [results.md](results.md#requirement-5).

## Where everything lives

| What | Where |
| --- | --- |
| Explanation of every idea and the reasons | [ideas-and-design.md](ideas-and-design.md) |
| Step-by-step guide in Arabic | [project-guide.md](project-guide.md) |
| Every command | [commands.md](commands.md), [FReq_06/docs/commands.md](../FReq_06/docs/commands.md) |
| Every number and its limits | [results.md](results.md) |
| The first real run of requirement 6 | [FReq_06/docs/run-log.md](../FReq_06/docs/run-log.md) |
| What was executed and what was not | [FReq_06/docs/verification-status.md](../FReq_06/docs/verification-status.md) |
| Each point of the requirement against the code | [FReq_06/docs/compliance.md](../FReq_06/docs/compliance.md) |
| What went wrong and what fixed it | [problems-and-solutions.md](problems-and-solutions.md), [troubleshooting.md](troubleshooting.md) |

## Repeat everything from a clean machine

1. Install Git and Docker Desktop, see [environment-setup.md](environment-setup.md).
2. Clone the repository and enter `FReq_06`.
3. `Copy-Item .env.example .env`, then fill the four secrets with the command in the table above.
4. `docker compose up --build -d`, then `docker compose ps -a` until every container is healthy.
5. Open Grafana on `http://localhost:3000`, the admin page on `http://localhost:5173/admin/alerts` and Mailpit on `http://localhost:8025`.
6. Run the four proofs in order and keep the output and the screenshots.
7. Compare with the results above. A difference is a defect to record in [problems-and-solutions.md](problems-and-solutions.md).
