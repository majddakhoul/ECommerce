# Tools reference

> Part of the [ECommerce](../README.md) repository. Back to the [documentation index](README.md).

[Repository](../README.md) · [Documentation index](README.md) · [Environment setup](environment-setup.md) · [Environments](environments.md) · [Tools reference](tools-reference.md) · [Testing guide](testing-guide.md) · [Commands](commands.md) · [Results](results.md) · [Troubleshooting](troubleshooting.md) · [Complete reference](complete-reference.md)

**ملخص بالعربية.** تشرح هذه الصفحة كل أداة استُخدمت في المشروع: ما هي، وكيف تعمل، وما وظيفتها بالضبط في منصة التجارة الإلكترونية، وأين تجد ملفاتها. الترتيب من الأسفل إلى الأعلى: التشغيل، ثم التطبيق، ثم الاتصال بين الخدمات، ثم المراقبة، ثم الاختبار.

Every tool used by the project is described here with the same four questions: what it is, how it works, what it does in this project and where its files are. The sections follow the order in which a request travels, from the way the stack is started to the way it is tested.

## Contents

- [Running the stack](#running-the-stack)
- [The application](#the-application)
- [Data and messaging](#data-and-messaging)
- [Services talking to each other](#services-talking-to-each-other)
- [Monitoring and observability](#monitoring-and-observability)
- [Testing and load](#testing-and-load)
- [Client applications](#client-applications)
- [How the tools fit together](#how-the-tools-fit-together)

## Running the stack

### Docker

**What it is.** A way to package a program together with everything it needs into an image, and to run that image as an isolated process called a container.

**How it works.** An image is built from a `Dockerfile`, one instruction per layer. Layers that did not change are reused, which is why the first build of the PHP image is slow (the gRPC extension is compiled) and the next ones take seconds. A container has its own file system and network, and sees the outside only through the ports and volumes it is given.

**Role here.** Every service runs in a container, so nothing but Docker Desktop has to be installed. The images are `ecommerce-backend` (PHP 8.3 CLI), the Go inventory service (built with `golang:1.24-alpine`, run on `alpine:3.20`) and the web client (built with `node:22-alpine`, served by `nginx:1.27-alpine`).

**Files.** `ECBackend/Dockerfile`, `ECInventory/Dockerfile`, `ECWeb/Dockerfile` and the `.dockerignore` next to each.

### Docker Compose

**What it is.** A file, `docker-compose.yml`, that describes a set of containers and how they relate.

**How it works.** Each service names an image or a build, its environment, ports, volumes, a health check and the services it depends on. `docker compose up` creates the network and the volumes, builds what is missing and starts the services in dependency order, waiting for a dependency to be healthy when `condition: service_healthy` is used. A profile (`tools`) marks services that start only when asked, such as the k6 load tester.

**Role here.** One command starts the 21 containers of requirement 6. The values come from `.env`, with defaults in the file, so an empty variable never breaks the start. Named volumes (`db_data`, `inventory_db_data`, `rabbitmq_data`, `redis_data`, `prometheus_data`, `alertmanager_data`, `grafana_data`, `loki_data`, `product_images`) keep data when the containers are removed.

**Files.** `FReq_02_03`, `FReq_04`, `FReq_05` and `FReq_06` each have a `docker-compose.yml`. The ports are listed in [environments.md](environments.md#ports).

### nginx

**What it is.** A web server that is also used as a reverse proxy and load balancer.

**How it works.** It accepts a request, chooses one server from an `upstream` group and forwards the request to it. It can add and remove headers, write its own access log and answer some paths itself.

**Role here.** In requirement 5 it spreads the traffic over `app1`, `app2` and `app3` on port 8000 and adds the header `X-Served-By`, so each answer shows who produced it. In requirement 6 it also creates the correlation id, writes its access log as JSON, and answers `404` for `/metrics`. The web client image uses a second, small nginx to serve the built React files.

**Files.** `FReq_06/docker/nginx/nginx.conf`, `FReq_06/ECWeb/nginx.conf`.

## The application

### PHP and Laravel

**What it is.** Laravel is a PHP framework for web applications. It provides routing, middleware, an ORM (Eloquent), migrations, queues, events, validation and a test runner.

**How it works.** A request is matched to a route, passes through a chain of middleware, reaches a controller and returns a response. Eloquent maps tables to classes. Jobs are pushed to a queue and run later by a worker. Events can be broadcast to a WebSocket server.

**Role here.** The REST API of the shop: login, roles, products, carts and orders, in six versions (`/api/v1` to `/api/v6`). Requirement 4 adds the two processing modes `sync` and `async` under every versioned prefix. Requirement 6 adds the metrics endpoint, the correlation id middleware, the JSON log format, the secret masking and the alert webhook.

**Libraries.** `tymon/jwt-auth` (JWT login), `spatie/laravel-permission` (roles and permissions), `vladimir-yuldashev/laravel-queue-rabbitmq` and `php-amqplib` (queues on RabbitMQ), `laravel/reverb` and `pusher/pusher-php-server` (WebSocket), `grpc/grpc` and `google/protobuf` (calls to the inventory service).

**Files.** `ECBackend` in each requirement folder. The routes are in `routes/api.php`, the business code in `app`, the tests in `tests`.

### Composer

**What it is.** The PHP package manager. `composer.json` lists the packages and `composer.lock` pins their exact versions.

**Role here.** `composer install` reads the lock file, so every machine and every image gets the same versions. The Docker build runs it with `--no-dev`.

### Go

**What it is.** A compiled language with built-in concurrency and a strong standard library.

**How it works.** The code is compiled to one static binary, so the final image holds only that binary on Alpine Linux.

**Role here.** The inventory service. It owns the stock, which makes the stock change one atomic statement instead of a read followed by a write. It is small enough that the whole service can be tested with an in-memory store.

**Files.** `ECInventory`. The entry point is `cmd/server`, the code is under `internal` (`service`, `store`, `transport`, `events`, `logging`, `metrics`, `config`, `seed`, `domain`, `validation`).

## Data and messaging

### MySQL

**What it is.** A relational database.

**Role here.** Two instances, because the stock lives in its own service. `ec6_db` holds users, products, carts and orders (host port 3307). `ec6_inventory_db` holds the stock and the reservations (host port 3308).

### Redis

**What it is.** An in-memory data store with keys, values, expiry and atomic operations.

**How it works.** It is fast because data lives in memory. Here it is started with an append-only file and a volume, so data survives a restart, and with the policy `noeviction`, so a full memory produces a loud error instead of silently dropping a key.

**Role here.** Shared state for the three instances: the cart lock per user, the done marker and the lock of the `OnceGuard`, and the cache.

### RabbitMQ

**What it is.** A message broker. A producer puts a message into a queue, a consumer takes it when it can.

**How it works.** Messages wait in a queue as `ready` until a consumer takes them and acknowledges them. A message that is rejected without requeue goes to a dead letter queue, so one bad message cannot block the queue behind it. The plugin `rabbitmq_management` gives the web page on port 15672 and `rabbitmq_prometheus` exposes the metrics on port 15692.

**Role here.** Work that should not delay a request goes through it: order mail (queue `emails`) and broadcast events (queue `broadcasts`). The inventory service publishes stock change events. The number of ready messages is the value behind the panel `Queue size` and the alert `QueueBacklogGrowing`.

### Laravel Reverb

**What it is.** A WebSocket server that speaks the Pusher protocol and is part of the Laravel ecosystem.

**Role here.** It pushes live updates to the browser: stock changes, product changes, cart changes and order status changes. Private channels (`orders.user.{id}`, `orders.admin`, `cart.{id}`) are authorised against the JWT, so one user cannot listen to another. The web client connects with `laravel-echo` and `pusher-js`.

## Services talking to each other

### gRPC and Protocol Buffers

**What it is.** gRPC is a way to call a function in another process as if it were local. Protocol Buffers is the interface description and the compact binary format that carries the data.

**How it works.** The contract is written once in `proto/inventory.proto`. A generator (`protoc`) produces client and server code for each language. A call carries metadata, which is a set of headers, and a call can be intercepted on both sides.

**Role here.** Laravel calls the inventory service for every stock operation: read, set, delete, reserve and release. The correlation id travels in the metadata `x-correlation-id`, and an interceptor on the Go side reads it and counts the call for the metrics.

**Files.** `proto/inventory.proto`, `ECInventory/internal/transport`, and the PHP gateway in `ECBackend/app`.

### Postman

**What it is.** A desktop tool for sending HTTP requests and saving them in collections.

**Role here.** One collection per version (`Requirement-1-v1` to `Requirement-6-v6`) in `ECBackend/postman`. They use variables for the address and the token. The v6 collection adds the alert webhook and the admin alert routes. The collections are valid JSON, and the ones for requirements 4 to 6 were generated by script and not run in Postman.

## Monitoring and observability

### Prometheus

**What it is.** A database for numbers over time and a rule engine for alerts.

**How it works.** It pulls: every 5 seconds it visits each target on `/metrics`, reads the text lines (`name{labels} value`) and stores them with the time. It is queried in PromQL, for example `rate(ecommerce_http_requests_total[1m])`. Every 5 seconds it also evaluates the rules in `alerts.yml`. A rule whose condition holds for its whole `for` period becomes `firing` and is sent to Alertmanager.

**Role here.** It scrapes the three Laravel instances, the inventory service, RabbitMQ, Alertmanager and itself. It holds the three alert rules and the reasons for their thresholds.

**Files.** `FReq_06/docker/prometheus/prometheus.yml` and `alerts.yml`. Port 9090.

### Alertmanager

**What it is.** The program that manages alerts after they fire.

**How it works.** It receives alerts, groups similar ones, waits (10 seconds here) so one message can carry several alerts, repeats a message only after a delay, sends a resolved message when the alert ends, and routes by label to receivers.

**Role here.** It delivers the alerts to the Laravel webhook (always), and to email and Telegram when they are configured. Its configuration is generated at start by `render-config.sh` from the environment, so no secret is stored in the repository, and a channel is created only when all its values are present.

**Files.** `FReq_06/docker/alertmanager`. Port 9093.

### Grafana

**What it is.** A web application that draws dashboards. It stores no data of its own.

**How it works.** It reads from data sources and shows each panel as the result of a query. Data sources and dashboards can be loaded from files (provisioning), which makes them identical on every machine.

**Role here.** The dashboard `ECommerce - Is the system OK?` (requests per instance, p95 response time, 5xx errors, queue size, firing alerts and the alert log) and the dashboard `ECommerce - Logs and one request`. Port 3000.

**Files.** `FReq_06/docker/grafana/provisioning` and `FReq_06/docker/grafana/dashboards`.

### Loki

**What it is.** A store for logs, designed like Prometheus but for text.

**How it works.** It indexes only the labels of a log stream (here `service` and `level`) and keeps the text compressed, which makes it light. Searches use LogQL: first a selector such as `{service="app1"}`, then filters such as `|= "text"` and parsers such as `| json`. Structured metadata, here the `correlation_id`, is searchable without becoming a label. Logs are kept for 7 days.

**Role here.** The single place where the logs of every container can be searched, which is what makes tracing one request and proving that no secret was logged possible.

**Files.** `FReq_06/docker/loki/loki-config.yaml`. Port 3100, volume `loki_data`.

### Alloy

**What it is.** A collector from Grafana that reads logs, transforms them and sends them on.

**How it works.** It discovers the containers through the Docker socket, tails their output, parses the JSON lines, promotes `level` to a label and `correlation_id` to structured metadata, and pushes the result to Loki.

**Files.** `FReq_06/docker/alloy/config.alloy`.

### Mailpit

**What it is.** A fake mail server for development. It accepts mail over SMTP and never delivers it.

**How it works.** SMTP arrives on port 1025, which is not a web page. The messages are shown on the web page at port 8025.

**Role here.** It catches the order mail and the alert mail without any real account. It is the default mail destination of the stack. Gmail can replace it by setting a user, an application password and the Gmail host in `.env`.

## Testing and load

### PHPUnit

**What it is.** The PHP test framework used through `php artisan test`.

**Role here.** The Laravel suite of each requirement. It runs on in-memory SQLite and replaces the gRPC gateway with a fake, so it needs neither MySQL nor the Go service. The test environment uses the array cache and the in-memory metric store. See [testing-guide.md](testing-guide.md).

### The Go test tool

**What it is.** `go test`, built into the language. With `-race` it detects unsynchronised access to shared memory. With `-tags integration` it also runs the tests that need a real MySQL.

**Role here.** Tests of the service, the events, the RabbitMQ publisher, the configuration, the logging, the metrics and the gRPC interceptors. A fake broker replaces RabbitMQ in the publisher tests.

### Vitest and Testing Library

**What they are.** A test runner for TypeScript projects and a set of helpers for testing React components.

**Role here.** 33 unit tests of the web client: order rules, stock events, dashboard calculations, configuration, mappers and the alert model.

### k6

**What it is.** A load testing tool. A script written in JavaScript describes the scenario and the thresholds. The run fails if a threshold is not met.

**Role here.** It starts from the container (`--profile tools`) and drives the platform through nginx: `scale.js` (500 requests over 120 seconds, counted per instance), `cart.js`, `mail.js`, `orders.js`, `race.js`, `compare.js`, `consistency.js` and the failover scripts. See [testing-guide.md](testing-guide.md#load-and-behaviour-tests).

### The proof scripts

**What they are.** Four scripts in `FReq_06/scripts`, each written for PowerShell and for bash, that demonstrate requirement 6 on a running stack: load with the dashboard, an alert for a stopped service, one request followed by one id, and no secret in the logs.

## Client applications

### React, TypeScript and Vite

**What they are.** React builds interfaces from components. TypeScript adds types. Vite is the development server and the bundler.

**Role here.** The web client `ECWeb`: shop, cart, orders, profile and the admin pages including the alert page `/admin/alerts`. Data is fetched with `@tanstack/react-query` and `axios`, routing uses `react-router-dom`, live updates use `laravel-echo` with `pusher-js`. Port 5173.

### Flutter

**What it is.** A toolkit for mobile and desktop applications written in Dart.

**Role here.** The client of requirement 1. It uses `flutter_bloc`, `dio` and `get`. It is not part of the Docker stack.

**Files.** `FReq_01/ECFrontend`.

## How the tools fit together

```text
browser or Flutter app
        |
      nginx :8000  ---- creates the correlation id, balances the load
        |
  app1 app2 app3  ---- Laravel, one set of metrics each
     |       |
     |     MySQL, Redis
     |
     +--gRPC--> inventory service ---- MySQL
     |
     +--queue--> RabbitMQ --> workers, consumer --> Reverb --> browser

  every container writes JSON to its output
        |
      Alloy --> Loki
  every target exposes /metrics
        |
   Prometheus --> Alertmanager --> Laravel webhook, email
        |
      Grafana  (reads Prometheus and Loki)
```

Next: [environments.md](environments.md) for the settings of each environment, [commands.md](commands.md) for every command, and [testing-guide.md](testing-guide.md) for every test.
