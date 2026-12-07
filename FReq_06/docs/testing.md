# Testing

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

## Laravel

From `ECBackend`:

```powershell
php artisan test
```

The suite has 240 tests and 860 assertions. The requirement 4 tests are in `tests/Feature/V4`, the requirement 5 tests in `tests/Feature/V5`, the requirement 6 tests in `tests/Feature/V6` and `tests/Unit`.

| Test class | What it proves |
| --- | --- |
| `ProcessingModeTest` | The mode follows the path and appears in `X-Processing-Mode`. Both modes expose the authentication endpoints. Earlier versions carry no mode header. The bare `/api/v4` prefix does not exist |
| `OrderProcessingTest` | Async queues the mail job and publishes the event, sync sends the mail inline and publishes nothing. A job that runs twice delivers once. Cancellation restocks and publishes. Order events target the owner and the admin channels |
| `RealtimeEventsTest` | The product lifecycle, the cart and checkout publish in async mode and nothing in sync mode. The gateway asks the inventory service to publish only in async mode |
| `StockEventHandlerTest` | A valid event is broadcast once, a new event id is broadcast again, malformed events are rejected, and the event uses the public `stock` channel |
| `BroadcastAuthTest` | The owner may join their order and cart channels, another user may not, an administrator may join `orders.admin` but not a customer cart, a missing token is refused, and a deactivated user is refused |

Requirement 5 adds 12 tests in `tests/Feature/V5`:

| Test class | What it proves |
| --- | --- |
| `OnceGuardTest` | The work runs once. A second call is `DUPLICATE`. A call made while another holds the lock is `BUSY` and does not run, and runs after the lock is released. A failed run leaves no marker and can be retried |
| `ConcurrentDeliveryTest` | A mail job and a stock event arriving while another worker holds the lock are neither sent nor broadcast, and are sent or broadcast once after it is released |
| `CartConcurrencyTest` | A cart change while the user's lock is held answers `409`. The cart read is the same in sync and async mode |
| `InstanceHeaderTest` | `X-Served-By` is on successful and on rejected responses, follows `INSTANCE_NAME`, and is exposed to browsers by CORS |

The array cache of the test environment implements the same lock interface as Redis, so these tests prove the logic of the guard and of the cart lock. They cannot prove that two real processes compete correctly. That is what `loadtest/cart.js`, `loadtest/mail.js` and the failover run are for, see [load-testing.md](load-testing.md).

`tests/Support/PusherLikeBroadcaster.php` is a test double that mimics the Pusher signature, because the Reverb and Pusher packages could not be installed in the environment where the tests were written. Run the suite after `composer install` to confirm nothing depends on the double.

## Go

From `ECInventory`:

```powershell
go test -race ./internal/...
```

| Package | What it proves |
| --- | --- |
| `internal/events` | Event construction, the JSON shape, the context flag |
| `internal/events/rabbitmq` | Publisher buffering, confirms, reconnect, drop on a full buffer, drain on close, tested with a fake broker |
| `internal/service` | `SetStock`, `DeleteStock`, `Reserve` and `Release` publish exactly once after the commit, and publish nothing when the context flag is absent |
| `internal/config` | The new `RABBITMQ_*` and `EVENT_BUFFER` variables |

The real AMQP adapter in `internal/events/rabbitmq/broker` is only compiled in the Docker build. It is not covered by a unit test. Runbooks 4 to 6 in [reliability.md](reliability.md) exercise it.

The integration tests of requirement 2 are unchanged:

```powershell
go test -tags integration -count=1 ./tests/integration/...
```

## React

From `ECWeb`:

```powershell
npm test
```

```powershell
npm run typecheck
```

| Test file | What it proves |
| --- | --- |
| `rules.test.ts` | Order status transitions, stock levels, event ordering rule, money formatting, role checks |
| `realtime.test.ts` | Stock updates in lists and carts, shortage detection, product upsert and removal, duplicate suppression |
| `dashboard.test.ts` | Revenue excludes cancelled orders, status counts, seven-day buckets, top products, benchmark statistics |
| `config.test.ts` | Mode selection, base path per mode (`/api/v6/...`), realtime disabled in sync mode, query parameter cleaning |
| `mappers.test.ts` | Wire format to domain model conversion |
| `alerts.test.ts` | Alert mapping, unknown severity becomes none, ordering by severity and recency, headline wording |

## Load measurement

[`loadtest/orders.js`](../loadtest/README.md) places orders against one mode. Run it once per mode and compare the two result files. The scripts `scale.js`, `cart.js`, `mail.js` and `failover` of requirement 5 are described in [load-testing.md](load-testing.md). The web client also has an admin page, Lab, that alternates between the two modes from the browser.

## Manual checks

| Check | Expected |
| --- | --- |
| `docker compose ps` | Three `app`, three `worker`, one `nginx`, `migrate` exited with code 0 |
| Twelve requests to `/api/v4/async/products` through `http://localhost:8000` | `X-Served-By` shows `app1`, `app2` and `app3` |
| `docker compose stop app2` and repeat | Only `app1` and `app3` answer, no error |
| RabbitMQ management, queue `emails` | Three consumers |
| Place an order with Mailpit running | One mail per recipient in Mailpit, never two |

The checks of the web client:

| Check | Expected |
| --- | --- |
| Two browsers, one admin and one user. The user places an order in async mode | The admin order list shows the order within a second and the dashboard counters change |
| The admin changes the status of that order | The user sees the status badge change without reloading |
| The admin changes a product stock | Product cards of both browsers show the new quantity and flash |
| A cart holds 5 units, the admin sets the stock to 2 | The cart shows the shortage message and the checkout button is disabled |
| Switch the client to sync on the profile page | The pill reads "Live updates off", no WebSocket is opened, and everything else still works |

## Requirement 6

From `ECBackend`:

```powershell
php artisan test --filter=V6
php artisan test --filter=Metrics
php artisan test --filter=SensitiveDataProcessor
```

| Test class | What it proves |
| --- | --- |
| `Feature/V6/MetricsEndpointTest` | `/metrics` answers in the Prometheus text format, API requests are counted with the instance label, the endpoint does not count itself, a server error reaches the error counter |
| `Unit/Metrics/PrometheusMetricsTest` | Empty registry still renders the headers, counting per instance, route, method and status, only 5xx reach the error counter, histogram buckets are cumulative, label values are escaped, two stores never share numbers |
| `Feature/V6/CorrelationIdTest` | A request without an id receives one, a valid incoming id is kept and echoed, an unsafe one is replaced, every request gets its own id |
| `Feature/V6/SecretsNeverReachTheLogsTest` | Logging in leaves neither the password nor the token in the logs, every request line is JSON with the id, a secret pushed into the logger is masked |
| `Unit/Logging/SensitiveDataProcessorTest` | Every sensitive key, token patterns, nesting, exceptions |
| `Feature/V6/AlertWebhookTest` | A missing or wrong token is rejected, the endpoint is closed when no token is configured, a malformed payload is a validation error, a critical alert is logged as critical, a warning as warning and a resolution as info, the administrator reads, filters, limits and clears the feed, a resolved alert leaves the firing list, the store keeps the configured number, a customer cannot read or clear it |
| `Feature/V6/VersionedRoutesTest` | Login and catalogue work under `v4`, `v5` and `v6` in both modes, route names follow `{version}.{mode}`, an unknown version returns the JSON 404 |

The metrics tests run without APCu because the application falls back to the in-memory store. The alert tests capture the log through the real `stderr` channel pointed at a temporary file, so they test the format that Loki receives.

Go, from `ECInventory`:

```powershell
go test -race ./internal/logging ./internal/metrics ./internal/events/... ./internal/service ./internal/config ./internal/transport/grpcapi
```

| Package | What it proves |
| --- | --- |
| `internal/logging` | One JSON object per line that uses the same field names as the Laravel logs, and every level is written in lower case |
| `internal/metrics` | The exporter output, counters and histogram |
| `internal/transport/grpcapi` | The correlation interceptor stores the incoming metadata value and leaves the context empty without metadata. The metrics interceptor records the call and its status code |
| `internal/events` | The event body carries the correlation id |

Static checks of the infrastructure files, run without Docker:

| Check | Command |
| --- | --- |
| Compose file resolves | `docker compose config -q` |
| Dashboards and provisioning are valid JSON and YAML | `python -c "import json,sys; json.load(open(sys.argv[1]))" docker/grafana/dashboards/system-health.json` |
| The Alertmanager renderer produces valid YAML for every combination of variables | `sh docker/alertmanager/render-config.sh` with each set of variables, then a YAML parser |

`promtool check rules`, `amtool check-config`, `nginx -t` and a Grafana start were not run in the authoring environment, see [verification-status.md](verification-status.md#requirement-6). The commands are in [commands.md](commands.md#static-validation).

The demonstrations on a running stack are described in [proofs.md](proofs.md).
