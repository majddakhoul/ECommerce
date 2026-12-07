# Configuration reference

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

Every setting of requirement 5 in one place, including everything that earlier requirements introduced. Files named `.env.example` are templates: copy them to `.env` and fill in the secrets. Real `.env` files are ignored by Git and must never be committed.

## Table of contents

- [Where each file is used](#where-each-file-is-used)
- [ECBackend](#ecbackend)
- [ECInventory](#ecinventory)
- [ECWeb](#ecweb)
- [Docker Compose](#docker-compose)
- [Values that must match](#values-that-must-match)
- [Secrets](#secrets)

## Where each file is used

| File | Used by | When |
| --- | --- | --- |
| `ECBackend/.env` | Laravel, the worker, the consumer, Reverb | Running without Docker |
| `ECInventory` environment | The Go service | Variables set in the shell or in compose. The service has no `.env` loader |
| `ECWeb/.env` | Vite | Running `npm run dev` without Docker |
| `FReq_06/.env` | `docker-compose.yml` | Running `docker compose up` |

## ECBackend

### Application and security

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_KEY` | empty | Encryption key, generate with `php artisan key:generate` |
| `JWT_SECRET` | empty | Token signing key, generate with `php artisan jwt:secret` |
| `JWT_TTL` | `60` | Access token lifetime in minutes |
| `JWT_REFRESH_TTL` | `20160` | Refresh window in minutes |
| `APP_DEBUG` | `true` | Must be `false` outside local development |
| `LOGIN_MAX_ATTEMPTS` | `5` | Failed logins before a lock |
| `LOGIN_LOCKOUT_MINUTES` | `15` | Lock duration |
| `API_RATE_LIMIT` | `120` | Requests per minute per user or IP. The Docker file raises it for load tests |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:5173,http://127.0.0.1:5173` | Full origins allowed to call the REST API |

### Database and cache

| Variable | Default | Purpose |
| --- | --- | --- |
| `DB_CONNECTION` | `mysql` | Database driver |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` | Database address |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `auth_system`, `root`, empty | Credentials |
| `CACHE_STORE` | `database` in the template | Use `file` only for one process on one machine. Several instances need a shared store: `database` (atomic locks, slower) or `redis`. Docker uses `redis` so that every container shares the cart, the locks and the idempotency keys |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | `127.0.0.1`, `6379`, `null` | Used when the cache is Redis |

### Monitoring (requirement 6)

All values are read from `.env` by `docker-compose.yml`. Secrets belong in `.env` only. The file is excluded by `.gitignore`, and `.env.example` holds no real value.

| Variable | Default | Purpose |
| --- | --- | --- |
| `PROMETHEUS_PORT` | `9090` | Host port of Prometheus |
| `ALERTMANAGER_PORT` | `9093` | Host port of Alertmanager |
| `GRAFANA_PORT` | `3000` | Host port of Grafana |
| `GRAFANA_ADMIN_USER`, `GRAFANA_ADMIN_PASSWORD` | `admin`, `admin` | Grafana sign-in. Change them outside a local machine |
| `LOKI_PORT` | `3100` | Host port of Loki |
| `RABBITMQ_METRICS_PORT` | `15692` | Host port of the RabbitMQ Prometheus endpoint |
| `ALERT_WEBHOOK_TOKEN` | `change-me-alert-token` | Bearer token that Alertmanager sends and Laravel requires. Empty makes the webhook answer 503 |
| `ALERTS_KEEP` | `100` | Number of alerts kept for the admin feed (Laravel) |
| `ALERT_SMTP_HOST` | `mailpit:1025` | Mail server of the email receiver. `smtp.gmail.com:587` sends to a real Gmail inbox |
| `ALERT_SMTP_REQUIRE_TLS` | `false` | `false` for Mailpit, which has no TLS. `true` for Gmail |
| `ALERT_SMTP_USER` | empty | Gmail address that sends the alerts. Not needed for Mailpit |
| `ALERT_SMTP_PASSWORD` | empty | Gmail app password of 16 characters. Never the account password. Not needed for Mailpit |
| `ALERT_EMAIL_TO` | `admin@ecommerce.local` | Recipient. With Mailpit this address alone switches the email receiver on. With any other host the user and the password must be set as well |
| `ALERT_EMAIL_FROM` | `alerts@ecommerce.local` | Sender address when no Gmail user is set |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | empty | The Telegram receiver exists only when both are set and the chat id is numeric |
| `LOG_CHANNEL` | `stderr` in Docker | Laravel writes JSON lines to standard error, see [logging-and-tracing.md](logging-and-tracing.md) |
| `LOG_LEVEL` | `debug` | Lowest level written |

How the values are used is in [alerting.md](alerting.md#alertmanager-configuration).

### Instances and locks (requirement 5)

| Variable | Default | Purpose |
| --- | --- | --- |
| `INSTANCE_NAME` | the host name | Value of the `X-Served-By` header. Docker sets `app1`, `app2`, `app3` |
| `PHP_CLI_SERVER_WORKERS` | `1` outside Docker | Requests handled in parallel by one `artisan serve`. Docker passes `PHP_WORKERS` (default 4) |
| `CART_LOCK_SECONDS` | `30` | Longest time a cart lock is held before it expires |
| `CART_LOCK_WAIT_SECONDS` | `5` | How long a cart change waits for the lock before answering `409` |
| `JOB_LOCK_SECONDS` | `120` | Lock held while a worker sends one mail. Longer than the slowest send |
| `JOB_DEDUPE_TTL` | `86400` | How long a sent mail is remembered, in seconds |
| `JOB_BUSY_RELEASE` | `10` | Delay before a job that found the lock taken is tried again |
| `RABBITMQ_STOCK_LOCK_SECONDS` | `30` | Lock held while one stock event is broadcast |

### Queue and RabbitMQ

| Variable | Default | Purpose |
| --- | --- | --- |
| `QUEUE_CONNECTION` | `rabbitmq` | Queue driver |
| `RABBITMQ_HOST`, `RABBITMQ_PORT` | `127.0.0.1`, `5672` | Broker address |
| `RABBITMQ_USER`, `RABBITMQ_PASSWORD` | `guest`, `guest` | Broker credentials. `guest` works from localhost only |
| `RABBITMQ_VHOST` | `/` | Virtual host |
| `RABBITMQ_QUEUE` | `default` | Default queue name |
| `QUEUE_EMAILS`, `QUEUE_BROADCASTS` | `emails`, `broadcasts` | Names of the job queues |
| `RABBITMQ_STOCK_PREFETCH` | `20` | Unacknowledged messages per consumer |
| `RABBITMQ_STOCK_MAX_ATTEMPTS` | `3` | Tries before a stock message is dead-lettered |
| `RABBITMQ_STOCK_DEDUPE_TTL` | `3600` | Seconds an `event_id` is remembered |

The exchange, queue and routing key names of the stock flow are defined in `config/messaging.php`. They can be overridden with `RABBITMQ_EVENTS_EXCHANGE`, `RABBITMQ_STOCK_ROUTING_KEY`, `RABBITMQ_STOCK_QUEUE`, `RABBITMQ_STOCK_DLX`, `RABBITMQ_STOCK_DEAD_KEY` and `RABBITMQ_STOCK_DLQ`, and the defaults equal those of the Go service. The failed-job exchange is `RABBITMQ_FAILED_EXCHANGE` (`ec.jobs.failed`).

### Reverb

| Variable | Default | Purpose |
| --- | --- | --- |
| `BROADCAST_CONNECTION` | `reverb` | Broadcast driver |
| `REVERB_APP_ID` | `ecommerce` | Application id |
| `REVERB_APP_KEY` | empty | Public key, also given to the browser |
| `REVERB_APP_SECRET` | empty | Secret used to sign private channels. Never send it to the browser |
| `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | `localhost`, `8080`, `http` | Address the API uses to publish |
| `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT` | `0.0.0.0`, `8080` | Address the server binds to |
| `REVERB_ALLOWED_ORIGINS` | `localhost,127.0.0.1` | Host names allowed to connect. No scheme, no port |

### Inventory gateway

| Variable | Default | Purpose |
| --- | --- | --- |
| `INVENTORY_GRPC_HOST`, `INVENTORY_GRPC_PORT` | `127.0.0.1`, `50051` | Address of the Go service |
| `INVENTORY_API_KEY` | `change-me` | Shared key sent as gRPC metadata. Must equal the Go service value |
| `INVENTORY_GRPC_TIMEOUT` | `2` | Deadline in seconds for each call |

### Mail

| Variable | Default | Purpose |
| --- | --- | --- |
| `MAIL_MAILER` | `smtp` | `smtp` sends order mails to Mailpit. `log` writes them to the log instead |
| `MAIL_HOST`, `MAIL_PORT` | `127.0.0.1`, `2525` | SMTP server. Gmail uses `smtp.gmail.com` and `587` |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | `null` | SMTP credentials. Gmail needs an App Password |
| `MAIL_SCHEME` | `null` | `smtp` for STARTTLS on 587 |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `hello@example.com`, app name | Sender |

## ECInventory

| Variable | Default | Purpose |
| --- | --- | --- |
| `GRPC_HOST`, `GRPC_PORT` | `0.0.0.0`, `50051` | gRPC listen address |
| `INVENTORY_API_KEY` | empty | Required key. Calls without it are rejected |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` | Inventory database |
| `DB_USER`, `DB_PASSWORD`, `DB_NAME` | `inventory`, empty, `inventory` | Inventory database credentials |
| `APP_DB_HOST`, `APP_DB_PORT` | `127.0.0.1`, `3306` | Application database, read once to import existing stock |
| `APP_DB_USER`, `APP_DB_PASSWORD`, `APP_DB_NAME` | `root`, empty, `auth_system` | Application database credentials |
| `DB_MAX_OPEN_CONNS`, `DB_MAX_IDLE_CONNS` | `25`, `10` | Connection pool |
| `DB_CONN_MAX_LIFETIME_SECONDS` | `300` | Connection lifetime |
| `DB_MIGRATE_ATTEMPTS`, `DB_MIGRATE_DELAY_SECONDS` | `30`, `2` | Wait for the database at start |
| `SHUTDOWN_TIMEOUT_SECONDS` | `10` | Graceful stop |
| `RABBITMQ_HOST` | empty | When empty, event publishing is disabled |
| `RABBITMQ_PORT`, `RABBITMQ_USER`, `RABBITMQ_PASSWORD`, `RABBITMQ_VHOST` | `5672`, `guest`, `guest`, `/` | Broker connection |
| `RABBITMQ_EVENTS_EXCHANGE` | `ec.events` | Topic exchange |
| `RABBITMQ_STOCK_ROUTING_KEY` | `stock.changed` | Routing key |
| `RABBITMQ_STOCK_QUEUE` | `ec.stock.changed` | Queue read by Laravel |
| `RABBITMQ_STOCK_DLX`, `RABBITMQ_STOCK_DEAD_KEY`, `RABBITMQ_STOCK_DLQ` | `ec.events.dlx`, `stock.changed.dead`, `ec.stock.changed.dlq` | Dead-letter topology |
| `EVENT_BUFFER` | `1024` | In-memory buffer while the broker is unreachable. When the buffer is full the new event is dropped and logged, and the stock change itself is never blocked |

## ECWeb

| Variable | Default | Purpose |
| --- | --- | --- |
| `VITE_API_URL` | `http://localhost:8000` | API origin without a path |
| `VITE_API_MODE` | `async` | Initial mode, `sync` or `async`. A choice made in the interface is stored in `localStorage` and wins |
| `VITE_REVERB_APP_KEY` | empty | Must equal `REVERB_APP_KEY`. Empty disables realtime |
| `VITE_REVERB_HOST` | `localhost` | Reverb host seen by the browser |
| `VITE_REVERB_PORT` | `8080` | Reverb port seen by the browser |
| `VITE_REVERB_SCHEME` | `http` | `https` for secure sockets |

Vite reads these at build time. Restart `npm run dev` after editing, and rebuild the image after editing for Docker.

## Docker Compose

`FReq_06/.env.example` lists the variables that compose reads. Everything else is set inside `docker-compose.yml`.

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_KEY`, `JWT_SECRET` | empty, required | Application secrets |
| `INVENTORY_API_KEY` | `change-me` | Shared with the Go service |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | `ecommerce`, required, required | Reverb credentials. The key is also passed to the web build |
| `RABBITMQ_USER`, `RABBITMQ_PASSWORD` | `guest`, `guest` | Broker credentials |
| `APP_PORT` | `8000` | nginx, the single entry point of the API, on the host |
| `WEB_PORT` | `5173` | Web client on the host |
| `WEB_API_MODE` | `async` | Initial mode of the web build |
| `REVERB_PORT` | `8080` | WebSocket server on the host |
| `RABBITMQ_PORT`, `RABBITMQ_UI_PORT` | `5672`, `15672` | Broker and management UI |
| `INVENTORY_PORT` | `50051` | gRPC on the host |
| `ECOMMERCE_DB_PORT`, `INVENTORY_DB_PORT` | `3307`, `3308` | Databases on the host |
| `REDIS_PORT` | `6379` | Redis on the host |
| `API_RATE_LIMIT` | `1000000` | Rate limit raised for the load test |
| `PHP_WORKERS` | `4` | PHP workers inside each Laravel instance |
| `MAIL_MAILER` | `smtp` | Mail driver. Mailpit always runs and is on `8025` |

The stacks of [`FReq_02_03`](../../FReq_02_03/README.md) and [`FReq_04`](../../FReq_04/README.md) use overlapping host ports (`8000`, `50051`, `3307`, `3308`). Stop one stack before starting another, or change the ports in `.env`. Inside Docker, the instances, the `PHP_WORKERS` count, the Redis options and the nginx upstream are set in `docker-compose.yml` and `docker/nginx/nginx.conf`, not in `.env`.

## Values that must match

| Value | Appears in | Rule |
| --- | --- | --- |
| Reverb key | `REVERB_APP_KEY` and `VITE_REVERB_APP_KEY` | Identical |
| Inventory API key | `INVENTORY_API_KEY` of the API and of the Go service | Identical |
| Broker names | `config/messaging.php` and the Go `RABBITMQ_*` names | Identical. Change both or neither |
| Cache | Every Laravel process, instance and worker | The same store and the same Redis. Otherwise the cart, the locks and the mail idempotency keys are not shared |
| Secrets | `APP_KEY`, `JWT_SECRET` on every instance and worker | Identical. A token must be valid on every instance |
| Instance names | `INSTANCE_NAME`, the nginx upstream, k6 `INSTANCES` | The names in `X-Served-By`, in `nginx.conf` and in k6 must agree |
| Lock timings | `JOB_LOCK_SECONDS` against the slowest mail send, `CART_LOCK_WAIT_SECONDS` against the request timeout of nginx (60 s) | The lock must outlive the work, and the wait must end before nginx gives up |
| Allowed origins | `REVERB_ALLOWED_ORIGINS` | Host names that contain the browser's address |
| CORS | `CORS_ALLOWED_ORIGINS` | Full origin of the web client |
| Database | `DB_*` of the API and `APP_DB_*` of the Go service | Same schema when the Go service imports initial stock |

## Secrets

- `APP_KEY`, `JWT_SECRET`, `REVERB_APP_SECRET`, `MAIL_PASSWORD` and `INVENTORY_API_KEY` are secrets. Generate new values per environment.
- A value that was ever shared or committed is compromised. Rotate it: new application key, new JWT secret, new mail app password.
- `.gitignore` excludes `.env` and `.env.*` except `.env.example`.
