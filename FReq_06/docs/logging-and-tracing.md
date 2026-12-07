# Logging and tracing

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

**ملخص بالعربية.** يشرح هذا الملف السجلات بصيغة JSON، ومعرّف الارتباط الذي يرافق الطلب الواحد من nginx حتى العامل، وإخفاء كلمات المرور والرموز من السجلات، وكيف نبحث عن كل ما حدث لطلب واحد بنص واحد في Loki وGrafana.

Numbers tell you that something is wrong. Logs tell you what happened. This page explains how the platform writes its logs, how one request can be followed through every part of the system with a single identifier, and how passwords and tokens are kept out of the logs. For the numbers, see [monitoring.md](monitoring.md). For the alert lines that Laravel writes, see [alerting.md](alerting.md#delivery-channels). To watch it all work, see [proof 3](proofs.md#proof-3-trace-one-request-by-one-id) and [proof 4](proofs.md#proof-4-no-secret-reaches-the-logs).

## Contents

- [Log format](#log-format)
- [Correlation id](#correlation-id)
- [Secret masking](#secret-masking)
- [Shipping and storage](#shipping-and-storage)
- [Tracing one request](#tracing-one-request)
- [Tests](#tests)
- [Limits](#limits)

## Log format

Every application writes one JSON object per line to its standard output, and Docker collects it. One object per line is easy for a person to read in a terminal and easy for a program to search.

| Field | Meaning |
| --- | --- |
| `level` | How serious the line is: `debug`, `info`, `warning`, `error` or `critical` |
| `message` | A short, stable sentence saying what happened |
| `correlation_id` | The identifier of the request this line belongs to |
| `order_id` | The order concerned, when there is one |
| `user_id` | The signed-in user, when there is one. The inventory service does not know the user |
| Anything else | Extra details such as the alert name or the instance |

A line written by Laravel when an order is created looks like this:

```json
{"level":"info","message":"order created","order_id":42,"user_id":7,"correlation_id":"proof-1767000000-1234"}
```

Laravel writes this shape through `FlatJsonFormatter` on the `stderr` channel (`LOG_CHANNEL=stderr`), with `CorrelationProcessor` adding the identifier and `SensitiveDataProcessor` hiding secrets. The Go service builds the same shape with [`internal/logging`](../ECInventory/internal/logging/logging.go), so one rule can read both. nginx also writes its access log as JSON (the format called `balanced` in [`nginx.conf`](../docker/nginx/nginx.conf)), including the identifier, the status, the time taken and the instance that served the request.

## Correlation id

When a customer places an order, that single action touches nginx, one Laravel instance, the Go inventory service over gRPC, RabbitMQ and a queue worker. Without help, each of them writes its own log and nobody can tell which lines belong together. The fix is a label that travels with the request: the correlation id.

| Step | What happens | Where in the code |
| --- | --- | --- |
| nginx | Uses the `X-Correlation-Id` sent by the client if it looks safe, and makes one up otherwise. It passes the id on and writes it in its own log | Two `map` blocks and `proxy_set_header` in `nginx.conf` |
| Laravel | The `CorrelationId` middleware accepts an id made of 8 to 64 letters, digits and `. _ : -`, and creates a new one otherwise. The id goes into every log line and comes back in the response header `X-Correlation-Id` | `App\Http\Middleware\CorrelationId` |
| gRPC | The Laravel client sends the id as the metadata `x-correlation-id`. The Go service reads it and keeps it for the whole call | `internal/transport/grpcapi/interceptors.go` |
| RabbitMQ events | The Go service writes the id into the body of the `stock.changed` event, and the consumer logs it | `internal/events` |
| Queued jobs | A job stores the id when it is queued and restores it in the worker before it runs | `CarriesCorrelationId`, `PropagatesCorrelationId` |

Why not trust whatever the client sends? A header can contain a line break or a very long string, and copying it blindly into a log would let someone forge or flood log lines. So anything outside the allowed pattern is replaced, not repaired. Accepting a well-formed id from the client is still useful: a script, k6 or Postman can choose the id and then search for it.

## Secret masking

A log is read by many more people than a database is, so a password or a token that lands in it is a leak. [`SensitiveDataProcessor`](../ECBackend/app/Logging/SensitiveDataProcessor.php) cleans every record before it is written.

- Values stored under sensitive keys, at any depth, become `***REDACTED***`. The keys are `password`, `passwd`, `token`, `authorization`, `secret`, `api_key`, `api-key`, `apikey`, `cookie`, `private_key` and `credential`. Matching is by substring and ignores case, so `access_token` and `Authorization` are covered too.
- Secret-looking text inside strings is replaced as well: `Bearer <token>`, three-part JWTs, and fragments such as `password=...`. This applies to the message and to string values.
- Exceptions are described by class, message, code and file, never with a raw trace that could carry arguments.

The processor is part of the `stderr` channel that the containers use, next to the correlation processor. A new channel would have to list it too. The Go service does not log request bodies at all.

Two checks prove the rule. `SecretsNeverReachTheLogsTest` registers a user, logs in, uses the token and then searches every line that was written. [Proof 4](proofs.md#proof-4-no-secret-reaches-the-logs) does the same against the running stack, searching Loki.

## Shipping and storage

```text
containers --> Docker --> Alloy --> Loki --> Grafana
```

Alloy is a small collector. [`config.alloy`](../docker/alloy/config.alloy) tells it to look for containers every 5 seconds, read their output, parse the JSON and send it to Loki. Two choices there are worth knowing.

- `level` becomes a label. It has only five possible values, so searching for `{level="error"}` stays fast.
- `correlation_id` is stored as structured metadata and not as a label. It has a different value for every request, and as a label it would create one stream per request and exhaust Loki. As metadata it is still searchable without that cost.

Loki itself ([`loki-config.yaml`](../docker/loki/loki-config.yaml)) runs as a single process with files on disk, which is enough for development and for the demonstrations. Docker keeps its own copy of every line too, so `docker compose logs app1` keeps working.

## Tracing one request

Open the dashboard `ECommerce - Logs and one request` (uid `ecommerce-logs-trace`, file [`logs-and-tracing.json`](../docker/grafana/dashboards/logs-and-tracing.json)), type an id in the `correlation_id` box, and the first panel lists every line from nginx, the Laravel instance, the inventory service, the worker and the consumer, oldest first. The other panels show how many lines each service writes, the errors and criticals, and the order and mail lines.

The same search works from a terminal:

```bash
curl -G -s "http://localhost:3100/loki/api/v1/query_range" --data-urlencode 'query={service=~".+"} |= "YOUR-ID"'
```

The script [`scripts/proof-3-trace-one-request.sh`](../scripts/proof-3-trace-one-request.sh) places an order with a chosen id and checks that every kind of hop shows up.

## Tests

| Test | What it shows |
| --- | --- |
| `Feature/V6/CorrelationIdTest` | A request without an id receives one, a valid incoming id is kept and echoed, an unsafe one is replaced, every request gets its own id, and the context holds the id of the current request |
| `Feature/V6/SecretsNeverReachTheLogsTest` | Logging in leaves neither the password nor the token in the logs, every request line is one JSON object carrying the id, and a secret pushed straight into the logger is masked |
| `Unit/Logging/SensitiveDataProcessorTest` | Each key, each pattern, nesting and exceptions |
| `internal/logging/logging_test.go` | The Go line uses the same field names as the Laravel logs and every level is lower case |
| `internal/transport/grpcapi/interceptors_test.go` | The interceptor stores the incoming metadata value and leaves the context empty without metadata |

The commands are in [commands.md](commands.md#tests) and the results in [verification-status.md](verification-status.md#requirement-6).

## Limits

- Loki keeps its data on one volume with only its default retention. A production setup needs object storage and a retention period.
- Masking knows the usual key names and token shapes. A secret written as free text in an unusual form would slip through, which is why request bodies are not logged at all.
- `user_id` is missing on lines written before sign-in, and in the inventory service.
