# Environments

> Part of the [ECommerce](../README.md) repository. Back to the [documentation index](README.md).

[Repository](../README.md) · [Documentation index](README.md) · [Environment setup](environment-setup.md) · [Environments](environments.md) · [Tools reference](tools-reference.md) · [Testing guide](testing-guide.md) · [Commands](commands.md) · [Results](results.md) · [Troubleshooting](troubleshooting.md) · [Complete reference](complete-reference.md)

**ملخص بالعربية.** تشرح هذه الصفحة البيئات التي يعمل فيها المشروع (التطوير المحلي، Docker Compose، بيئة الاختبار الآلي)، وملفات `.env` ومعنى كل متغير، والمنافذ، وخطوات التشغيل لكل متطلب. تثبيت الأدوات نفسها موصوف في [environment-setup.md](environment-setup.md).

The project runs in three environments. They use the same code and differ only in where the services live and which values configure them.

## Contents

- [The three environments](#the-three-environments)
- [Which folder to run](#which-folder-to-run)
- [Configuration files](#configuration-files)
- [Variables of the compose file](#variables-of-the-compose-file)
- [Variables of the Laravel application](#variables-of-the-laravel-application)
- [Variables of the web client](#variables-of-the-web-client)
- [Variables of the inventory service](#variables-of-the-inventory-service)
- [Ports](#ports)
- [Running each requirement](#running-each-requirement)
- [Running requirement 6 step by step](#running-requirement-6-step-by-step)
- [Stopping and resetting](#stopping-and-resetting)

## The three environments

| Environment | Where services run | Used for | Configuration |
| --- | --- | --- | --- |
| Local development | Directly on the machine: `php artisan serve`, `go run`, `npm run dev`, a local MySQL | Writing code, running one service in a debugger | `.env` inside `ECBackend` and `ECWeb`, environment variables for the Go service |
| Docker Compose | Containers on one Docker network, started by `docker-compose.yml` | Running the whole platform, load tests, monitoring, the proofs | `.env` next to `docker-compose.yml` |
| Automated tests | In the test process, with in-memory SQLite, the array cache and a fake inventory gateway | `php artisan test`, `go test`, `npm test` | `phpunit.xml`, test code, no `.env` needed |

Requirements 1 to 3 can run locally. Requirements 4 to 6 are designed for Docker Compose because they need RabbitMQ, Reverb, Redis and several processes at once.

## Which folder to run

Each requirement folder is a complete, independent copy that contains everything of the earlier requirements. Run only one at a time, since they share ports.

| Folder | Contains | Start with |
| --- | --- | --- |
| `FReq_01` | Laravel API, Flutter client | local development |
| `FReq_02_03` | Adds the Go inventory service, versions v2 and v3, caching and performance tests | Docker Compose |
| `FReq_04` | Adds RabbitMQ, Reverb, sync and async processing, the React client | Docker Compose |
| `FReq_05` | Adds nginx, three application instances, three workers, Redis | Docker Compose |
| `FReq_06` | Adds Prometheus, Alertmanager, Grafana, Loki, Alloy, metrics, correlation id, alerts | Docker Compose |

## Configuration files

| File | Purpose | Committed |
| --- | --- | --- |
| `FReq_0X/.env.example` | Template for the compose file | Yes |
| `FReq_0X/.env` | Your real values for the compose file | No, ignored |
| `ECBackend/.env.example` | Template for Laravel when it runs without Docker | Yes |
| `ECBackend/.env` | Your real Laravel values | No, ignored |
| `ECWeb/.env.example` | Template for the web client | Yes |
| `ECWeb/.env` | Your real web client values | No, ignored |
| `docker/*` | Configuration of nginx, Prometheus, Alertmanager, Grafana, Loki and Alloy | Yes |

Create the compose file from the template:

```powershell
Copy-Item .env.example .env
```

```bash
cp .env.example .env
```

The first three secrets must be generated, never typed by hand and never shared. The generating commands are in [commands.md](commands.md#secrets).

## Variables of the compose file

These are read by `docker-compose.yml` of requirement 6. The earlier requirements use the subset that applies to them.

| Variable | Default | Meaning |
| --- | --- | --- |
| `APP_KEY` | none | Laravel encryption key. Format `base64:` followed by 32 random bytes |
| `JWT_SECRET` | none | Secret that signs login tokens |
| `INVENTORY_API_KEY` | `change-me` | Shared key between Laravel and the inventory service |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | `ecommerce`, none, none | Identity and secrets of the WebSocket server. The key is also given to the browser |
| `RABBITMQ_USER`, `RABBITMQ_PASSWORD` | `guest`, `guest` | Broker login. Change them outside a development machine |
| `API_RATE_LIMIT` | `1000000` | Requests per minute per client. High so load tests are not throttled. Lower it for normal use |
| `PHP_WORKERS` | `4` | Number of PHP server workers inside each application container |
| `WEB_API_MODE` | `async` | Processing mode the web client uses, `sync` or `async` |
| `MAIL_MAILER` | `smtp` | Mail driver. Leave `smtp` so mail reaches Mailpit |
| `PROMETHEUS_PORT`, `ALERTMANAGER_PORT`, `GRAFANA_PORT`, `LOKI_PORT` | 9090, 9093, 3000, 3100 | Host ports of the monitoring services |
| `RABBITMQ_METRICS_PORT` | `15692` | Host port of the RabbitMQ metrics |
| `GRAFANA_ADMIN_USER`, `GRAFANA_ADMIN_PASSWORD` | `admin`, `admin` | Grafana login. Change the password outside a development machine |
| `ALERT_WEBHOOK_TOKEN` | `change-me-alert-token` | Bearer token Alertmanager sends to the Laravel webhook. Must be the same value on both sides, which compose guarantees |
| `ALERT_SMTP_HOST` | `mailpit:1025` | Mail server for alert mail |
| `ALERT_SMTP_USER`, `ALERT_SMTP_PASSWORD` | empty | Credentials for a real mail server. Empty for Mailpit |
| `ALERT_SMTP_REQUIRE_TLS` | `false` | `true` for a real mail server such as Gmail |
| `ALERT_EMAIL_FROM`, `ALERT_EMAIL_TO` | `alerts@ecommerce.local`, `admin@ecommerce.local` | Sender and recipient of alert mail |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | empty | Both must be set for the Telegram receiver to be created |
| `*_PORT` (application, web, Reverb, RabbitMQ, inventory, databases, Redis) | see [Ports](#ports) | Host ports. Change one only when it clashes with something on the machine |

A mail channel other than Mailpit is enabled by setting its values. No file needs editing. A leaked value, including one pasted in a chat or a ticket, must be regenerated.

## Variables of the Laravel application

Used when Laravel runs without Docker. Inside Compose the compose file passes the values it needs, so the application `.env` is not required.

| Group | Variables | Meaning |
| --- | --- | --- |
| Application | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `INSTANCE_NAME` | Name, environment, key, debug output, URL, and the name returned in `X-Served-By` |
| Logging | `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | Where and how much is logged. Requirement 6 writes JSON lines |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The shop database |
| Session, cache, queue | `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Storage backends. The queue is `rabbitmq` |
| Broadcasting | `BROADCAST_CONNECTION`, `REVERB_*` | The WebSocket server |
| Redis | `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT` | Shared state |
| Authentication | `JWT_SECRET`, `JWT_TTL` | Token signing and lifetime |
| Inventory | `INVENTORY_GRPC_HOST`, `INVENTORY_API_KEY` | Address and key of the Go service |
| Mail | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS` | Where order mail goes |
| Alerts | `ALERT_WEBHOOK_TOKEN` | Token the webhook requires. An empty value closes the endpoint |

## Variables of the web client

| Variable | Meaning |
| --- | --- |
| `VITE_API_URL` | Address of the API, normally `http://localhost:8000` |
| `VITE_API_MODE` | `sync` or `async`, the version segment the client uses |
| `VITE_REVERB_APP_KEY` | Public key of the WebSocket server |
| `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME` | Where the browser connects for live updates |

Vite reads these when the client is built, so a change needs a rebuild of the web image.

## Variables of the inventory service

The Go service reads environment variables, which compose sets.

| Variable | Meaning |
| --- | --- |
| `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` | Inventory database. Without them the service falls back to memory |
| `GRPC_PORT` | gRPC port, `50051` |
| `METRICS_PORT` | Metrics port, `9100` |
| `INVENTORY_API_KEY` | Key that callers must send |
| `RABBITMQ_URL` | Broker address for stock events. Empty disables publishing |
| `SEED_PRODUCTS` | Whether to create starting quantities |

## Ports

| Port | Service | Notes |
| --- | --- | --- |
| 8000 | nginx and the API | The only API address clients use |
| 5173 | Web client | |
| 8080 | Reverb | WebSocket |
| 3000 | Grafana | Login `admin` |
| 9090 | Prometheus | Targets at `/targets`, alerts at `/alerts` |
| 9093 | Alertmanager | |
| 3100 | Loki | API, not a web page |
| 8025 | Mailpit web page | |
| 1025 | Mailpit SMTP | Not a web page |
| 15672 | RabbitMQ management | Login from `.env` |
| 15692 | RabbitMQ metrics | |
| 5672 | RabbitMQ AMQP | |
| 50051 | Inventory gRPC | |
| 3307 | Shop database | Host side. Container port is 3306 |
| 3308 | Inventory database | Host side |
| 6379 | Redis | |
| 9100 | Inventory metrics | Inside the Docker network only |

## Running each requirement

Requirement 1, locally, from `FReq_01/ECBackend`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

Requirements 2 to 6, from the requirement folder:

```powershell
Copy-Item .env.example .env
docker compose up -d --build
```

Requirements 4 to 6 also serve the web client on port 5173. The first build is slow because the PHP gRPC extension is compiled. Later builds reuse the cache.

## Running requirement 6 step by step

1. Install Docker Desktop and confirm it with `docker --version` and `docker compose version`.
2. Open a terminal in `FReq_06`.
3. Create the environment file with `Copy-Item .env.example .env`.
4. Fill `APP_KEY`, `JWT_SECRET` and `REVERB_APP_KEY` and `REVERB_APP_SECRET` with generated values from [commands.md](commands.md#secrets).
5. Start the platform with `docker compose up -d --build`.
6. Wait until every container is healthy: `docker compose ps`.
7. Open the pages: web client `http://localhost:5173`, Grafana `http://localhost:3000`, Prometheus `http://localhost:9090/targets`, Mailpit `http://localhost:8025`.
8. Check that all Prometheus targets are `UP`.
9. Run the four proofs from [testing-guide.md](testing-guide.md#the-four-proofs-of-requirement-6).

The meaning of the dashboards and alerts is in [FReq_06/docs](../FReq_06/docs/README.md).

## Stopping and resetting

| Goal | Command | Effect |
| --- | --- | --- |
| Stop, keep data | `docker compose stop` | Containers stop, volumes stay |
| Remove containers, keep data | `docker compose down` | Containers and network removed, volumes stay |
| Remove everything including data | `docker compose down -v` | Also deletes databases, logs and dashboards history |
| Rebuild one service | `docker compose up -d --build app1` | Rebuilds and restarts only that service |
| Reload configuration of a monitoring service | `docker compose up -d --force-recreate prometheus` | Picks up changed files |

More commands are in [commands.md](commands.md). Problems are in [troubleshooting.md](troubleshooting.md).
