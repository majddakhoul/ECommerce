# Testing guide

> Part of the [ECommerce](../README.md) repository. Back to the [documentation index](README.md).

[Repository](../README.md) · [Documentation index](README.md) · [Environment setup](environment-setup.md) · [Environments](environments.md) · [Tools reference](tools-reference.md) · [Testing guide](testing-guide.md) · [Commands](commands.md) · [Results](results.md) · [Troubleshooting](troubleshooting.md) · [Complete reference](complete-reference.md)

**ملخص بالعربية.** يشرح هذا الدليل كل أنواع الاختبارات في المشروع: اختبارات Laravel، اختبارات Go، اختبارات واجهة React، اختبارات الحمل بـ k6، البراهين الأربعة للمتطلب السادس، ومجموعات Postman. لكل نوع: ما الذي يختبره، وكيف يُشغَّل، وما النتيجة المتوقعة.

The project is tested at five levels. Each level answers a different question and costs a different amount of setup.

| Level | Question | Needs Docker | Section |
| --- | --- | --- | --- |
| Unit and feature tests | Does the code behave correctly in isolation | No | [Laravel](#laravel-tests), [Go](#go-tests), [Web client](#web-client-tests), [Flutter](#flutter-tests) |
| Integration tests | Does the code behave correctly against a real database | MySQL only | [Go integration](#go-integration-tests) |
| Load and behaviour tests | Does the running platform hold under load | Yes | [Load tests](#load-and-behaviour-tests) |
| Proofs | Does monitoring detect, alert, trace and protect | Yes | [Proofs](#the-four-proofs-of-requirement-6) |
| Manual checks | Do the requests work from a client | Yes | [Postman](#postman) |

Recorded numbers of past runs are in [results.md](results.md). Commands are in [commands.md](commands.md#tests).

## Contents

- [Laravel tests](#laravel-tests)
- [Go tests](#go-tests)
- [Go integration tests](#go-integration-tests)
- [Web client tests](#web-client-tests)
- [Flutter tests](#flutter-tests)
- [Load and behaviour tests](#load-and-behaviour-tests)
- [The four proofs of requirement 6](#the-four-proofs-of-requirement-6)
- [Postman](#postman)
- [Static checks](#static-checks)
- [Reading a result](#reading-a-result)

## Laravel tests

From `ECBackend` of the requirement:

```powershell
php artisan test
```

The suite runs on in-memory SQLite, the array cache and a fake inventory gateway (`tests/Support/FakeInventoryGateway.php`), so it needs neither MySQL, nor the Go service, nor RabbitMQ. Run a subset with `--filter`:

```powershell
php artisan test --filter=V6
php artisan test --filter=AuthTest
```

Requirement 6 currently runs 240 tests and 860 assertions.

| Test class | Requirement | What it proves |
| --- | --- | --- |
| `AuthTest` | 1 | Registration, login, roles in the response, token handling, disabled accounts, profile and password change |
| `LoginLockoutTest` | 1 | Failed attempts are counted, the account locks with `423`, the counter resets and an administrator can unlock |
| `UserTest` | 1 | Listing, filtering, creation, role-aware updates, deletion, role assignment and protection of the last administrator |
| `ProductTest` | 1 | Product CRUD, role limits, pagination, search, filters, image upload and cleanup |
| `CartTest` | 1 | Cart operations, stock limits, privacy between users, checkout |
| `OrderTest` | 1 | Placing orders, reservation and restoration of stock, ownership, status transitions, history after deletion |
| `RoleTest` | 1 | Role CRUD, built-in role protection, authorisation |
| `ApiVersionTest` | 2 | `/api/v1` and `/api/v2` return the same products, orders work under both, an unknown version returns the JSON `404` |
| `InventoryIntegrationTest` | 2 | Stock lives in the inventory service: listing, creation, update, deletion, rollback when the service is down, reservation, shortage message, `503` |
| `CatalogBeforeAfterTest` | 3 | v3 returns the same catalog as v2, cache hits, live stock under a cache hit, invalidation, ETag and `304`, stale data when invalidation is disabled |
| `PerformanceLabTest` | 3 | The administrator-only lab: flags, comparison of N+1 and eager loading, cache comparison, `EXPLAIN` |
| `V4/ProcessingModeTest` | 4 | The `sync` and `async` prefixes and the header showing the mode |
| `V4/OrderProcessingTest` | 4 | Order creation in both modes, queued mail, order status flow |
| `V4/StockEventHandlerTest` | 4 | Stock events from the inventory service update the catalog |
| `V4/RealtimeEventsTest` | 4 | Broadcast events are dispatched with the right payload |
| `V4/BroadcastAuthTest` | 4 | Private channels accept the owner and an administrator and reject others |
| `V5/CartConcurrencyTest` | 5 | Concurrent cart updates by one user are serialised |
| `V5/ConcurrentDeliveryTest` | 5 | The same message delivered twice is handled once |
| `V5/OnceGuardTest` | 5 | The shared done marker and lock prevent duplicate side effects |
| `V5/InstanceHeaderTest` | 5 | `X-Served-By` carries the instance name |
| `V5/VersionedRoutesTest` | 5 | Every route exists under each prefix and each mode |
| `V6/MetricsEndpointTest` | 6 | `/metrics` exposes the metric families, is not public through nginx, counts requests by route template |
| `V6/CorrelationIdTest` | 6 | A valid incoming id is kept, an invalid one is replaced, the id is in the response header and in log lines |
| `V6/SecretsNeverReachTheLogsTest` | 6 | Passwords, tokens and keys sent in requests never appear in the log output |
| `V6/AlertWebhookTest` | 6 | Token check, payload validation, severity mapped to log level, listing, filtering, retention limit, clearing, administrator-only access |
| `V6/VersionedRoutesTest` | 6 | Routes under every prefix, route names, alert routes only in v6, JSON `404` |
| `Unit/Metrics/PrometheusMetricsTest` | 6 | Counter, gauge and histogram rendering in the text format |
| `Unit/Logging/CorrelationProcessorTest` | 6 | The current id is attached to a record and absent when unset |
| `Unit/Logging/FlatJsonFormatterTest` | 6 | One valid JSON line per record, exceptions keep class and message |
| `Unit/Logging/SensitiveDataProcessorTest` | 6 | Sensitive keys are masked with `***REDACTED***` at any depth |

## Go tests

From `ECInventory`:

```bash
go test ./internal/...
go test -race ./internal/...
```

`-race` makes the Go runtime report unsynchronised access to shared memory. It needs a C compiler on some systems. The service tests use an in-memory store, so no database is needed.

| Package | What it proves |
| --- | --- |
| `internal/service` | Validation, merging of duplicate items, all-or-nothing reservation, shortage reasons, idempotent replay, release exactly once, retry on a duplicate insert, events on changes |
| `internal/seed` | Quantities stay in range, the same seed gives the same quantities, an empty product list is refused |
| `internal/config` | Defaults and environment overrides |
| `internal/events` | Event serialisation, correlation id round trip through the context, id present only when set |
| `internal/events/rabbitmq` | The publisher against a fake broker: routing, reconnection |
| `internal/logging` | The JSON line uses the same field names as the Laravel logs, every level is lower case |
| `internal/metrics` | The handler exposes counters and a cumulative histogram, successful calls are not counted as errors |
| `internal/transport/grpcapi` | The interceptor stores the incoming `x-correlation-id`, leaves the context empty without it, and records each call with its status code |

## Go integration tests

These run against a real MySQL and are excluded from the normal run by the build tag `integration`.

```powershell
$env:DB_USER="root"; $env:DB_PASSWORD=""; $env:DB_NAME="inventory"
go test -tags integration -count=1 -v ./tests/integration/...
```

| Test | Expectation |
| --- | --- |
| Ten concurrent reservations for stock 1 | Exactly one succeeds |
| Release | Stock is restored once, a second release changes nothing |
| Eight identical concurrent reservations | Stock decrements once |

Without the database variables the test retries the connection for about 30 seconds and looks as if it hangs.

## Web client tests

From `ECWeb`:

```bash
npm test
npm run typecheck
npm run build
```

`npm test` runs Vitest once with jsdom. `typecheck` runs the TypeScript compiler in strict mode without output. `build` runs the type check and then the production build.

| File | Tests | What it proves |
| --- | --- | --- |
| `rules.test.ts` | 6 | Order rules: quantities, totals, status transitions |
| `dashboard.test.ts` | 7 | Dashboard calculations from orders and products |
| `realtime.test.ts` | 5 | Live events update the local state correctly |
| `config.test.ts` | 5 | Reading the environment, default addresses, mode selection |
| `mappers.test.ts` | 4 | Conversion from API payloads to client models |
| `alerts.test.ts` | 6 | The alert model, severity ordering and the list shown on the admin page |

The total is 33 tests.

## Flutter tests

From `FReq_01/ECFrontend`:

```bash
flutter test
```

The tests cover validators, model parsing and `422` parsing. They were written for `/api/v1` and have not been repeated against later versions.

## Load and behaviour tests

These use k6 and need the running stack. They are started from the container so nothing has to be installed:

```powershell
docker compose --profile tools run --rm k6 run /scripts/scale.js
```

| Script | Requirement | Question | Pass condition |
| --- | --- | --- | --- |
| `race.js` | 2 | Do ten simultaneous orders for stock 1 oversell | `orders_created` 1, `orders_conflict` 9, `orders_unexpected` 0 |
| `compare.js` | 3 | How do latency and throughput change with each optimisation | Reported, compared by hand |
| `consistency.js` | 3 | Does an update appear in the next read | Zero stale reads |
| `orders.js` | 4 | How does `sync` compare with `async` for order requests | Thresholds on p95 and failed rate |
| `scale.js` | 5 | Is traffic spread across the instances | 500 requests, failure rate under `FAIL_RATE`, share per instance reported |
| `cart.js` | 5 | Is the cart the same on every instance | No difference between reads |
| `mail.js` | 5 | Is every order mail delivered once | No recipient has the same subject twice |
| `failover.ps1`, `failover.sh` | 5 | Does the platform keep serving when one instance stops | Failure rate stays under the limit while `app2` is stopped at 60 s and started at 100 s |

Variables of each script are in [FReq_06/loadtest/README.md](../FReq_06/loadtest/README.md). Always run from the requirement folder so the script paths resolve. One run on one machine is an observation, not an average, and differences of 10 to 20 percent are within the noise.

## The four proofs of requirement 6

The scripts are in `FReq_06/scripts`, in a PowerShell and a bash version. Each ends with `PASS` or `FAIL`.

| Proof | Script | What it does | Expected result |
| --- | --- | --- | --- |
| 1 Load and dashboard | `proof-1-load-and-dashboard` | Generates traffic through nginx and queries Prometheus | Request counters rise on every instance, p95 is computed |
| 2 Alert on a stopped service | `proof-2-alert-on-down` | Stops an instance, waits for `ServiceDown`, then starts it again | The alert is `firing`, reaches the webhook and Mailpit, and resolves after restart |
| 3 One request, one id | `proof-3-trace-one-request` | Sends one request with a known id and searches Loki for it | The id appears in the nginx, application and inventory logs |
| 4 No secrets in logs | `proof-4-no-secrets-in-logs` | Sends requests carrying known secrets, then searches Loki | The secrets are not found and `***REDACTED***` is |

Run from `FReq_06`:

```powershell
.\scripts\proof-1-load-and-dashboard.ps1
```

```bash
./scripts/proof-1-load-and-dashboard.sh
```

Wait about a minute after a start before running them, so Prometheus has scraped and Alloy has shipped the first logs. Items that need a person to look, such as the dashboard panels, are listed in [FReq_06/docs](../FReq_06/docs/README.md).

## Postman

Collections are in `ECBackend/postman`, one per version. Import a collection, set the `base_url` variable (`http://localhost:8000`) and run the login request first, which stores the token for the rest. The v6 collection adds the alert webhook and the administrator alert routes. The collections of requirements 4 to 6 are valid JSON and were produced by script, not executed in Postman.

## Static checks

| Check | Command | Looks for |
| --- | --- | --- |
| PHP style | `vendor/bin/pint --test` | Style differences from the Laravel standard |
| Go formatting | `gofmt -l .` | Files that are not formatted |
| Go analysis | `go vet ./...` | Suspicious constructs |
| TypeScript | `npm run typecheck` | Type errors |
| Compose file | `docker compose config` | Invalid YAML or unset variables |
| Prometheus rules | `promtool check rules docker/prometheus/alerts.yml` | Invalid rule syntax |

## Reading a result

- A green suite proves the behaviours listed above and nothing else. It does not prove that the stack starts, which is what the proofs do.
- A threshold failure in k6 is a result, not a crash. Read the metric that failed before changing anything.
- A proof that fails right after a start usually ran too early. Wait a minute and run it again before searching for a cause.
- A test that passes only alone and fails in the suite points to shared state, which is the main thing the V5 tests exist to catch.

Next: [results.md](results.md) for recorded runs, [troubleshooting.md](troubleshooting.md) for failures.
