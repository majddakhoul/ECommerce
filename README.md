# ECommerce

<p align="center">
<img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12">
<img src="https://img.shields.io/badge/Flutter-3.44-02569B?logo=flutter&logoColor=white" alt="Flutter 3.44">
<img src="https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white" alt="MySQL 8">
<img src="https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white" alt="Docker">
<img src="https://img.shields.io/badge/JWT-auth-000000?logo=JSON%20web%20tokens" alt="JWT">
<img src="https://img.shields.io/badge/Go-1.24-00ADD8?logo=go&logoColor=white" alt="Go 1.24">
<img src="https://img.shields.io/badge/gRPC-inventory.v1-244C5A?logo=grpc&logoColor=white" alt="gRPC">
<img src="https://img.shields.io/badge/Redis-7-DC382D?logo=redis&logoColor=white" alt="Redis 7">
<img src="https://img.shields.io/badge/RabbitMQ-3.13-FF6600?logo=rabbitmq&logoColor=white" alt="RabbitMQ 3.13">
<img src="https://img.shields.io/badge/React-18-61DAFB?logo=react&logoColor=black" alt="React 18">
<img src="https://img.shields.io/badge/license-MIT-green" alt="MIT License">
</p>

A full-stack e-commerce application built in six requirements for the Web Applications course at Damascus University: a Laravel 12 REST API with a Flutter client (requirement 1), an independent Go inventory service reached over gRPC (requirement 2), a measured performance and caching layer (requirement 3), and asynchronous queues with real-time updates through RabbitMQ and Laravel Reverb, with a React web client (requirement 4), and horizontal scaling with three Laravel instances behind an nginx load balancer, shared state in Redis, and k6 proof of the distribution (requirement 5), and finally monitoring: metrics, a Grafana dashboard, alerts that reach the admin and optionally Gmail, and logs that let you follow one request through every part (requirement 6).

[Requirement 1](FReq_01/README.md) · [Requirements 2 and 3](FReq_02_03/README.md) · [Requirement 4](FReq_04/README.md) · [Requirement 5](FReq_05/README.md) · [Requirement 6](FReq_06/README.md) · [Backend, requirement 1](FReq_01/ECBackend/README.md) · [Flutter client](FReq_01/ECFrontend/README.md) · [Backend, requirements 2 and 3](FReq_02_03/ECBackend/README.md) · [Inventory service](FReq_02_03/ECInventory/README.md) · [Documentation index](FReq_02_03/docs/README.md) · [Verification status](FReq_02_03/docs/verification-status.md) · [Web client](FReq_04/ECWeb/README.md) · [Requirement 4 documentation](FReq_04/docs/README.md) · [Requirement 5 documentation](FReq_05/docs/README.md) · [Requirement 6 documentation](FReq_06/docs/README.md) · [Monitoring](FReq_06/docs/monitoring.md) · [Alerting](FReq_06/docs/alerting.md) · [Scaling](FReq_05/docs/scaling.md) · [Documentation hub](docs/README.md) · [Environment setup](docs/environment-setup.md) · [Ideas and design](docs/ideas-and-design.md) · [Problems and solutions](docs/problems-and-solutions.md) · [Commands](docs/commands.md) · [Results](docs/results.md)

---

## Table of Contents

- [Repository Layout](#repository-layout)
- [How the Parts Connect](#how-the-parts-connect)
- [Features](#features)
- [Quick Start](#quick-start)
- [Demo Accounts](#demo-accounts)
- [Documentation](#documentation)
- [Tech Stack](#tech-stack)
- [Repository Rules](#repository-rules)
- [License](#license)

---

## Repository Layout

```text
ECommerce/
├── FReq_01/       Requirement 1: Laravel API (/api/v1) and the Flutter client
│   ├── ECBackend/
│   └── ECFrontend/
├── FReq_02_03/    Requirements 2 and 3: Laravel API (/api/v1, /api/v2, /api/v3), Go inventory service
│   ├── ECBackend/
│   ├── ECInventory/
│   ├── proto/
│   ├── loadtest/
│   ├── docker/
│   └── docs/
├── FReq_04/       Requirement 4: Laravel API (/api/v1 to /api/v4), Go inventory service, React web client
│   ├── ECBackend/
│   ├── ECInventory/
│   ├── ECWeb/
│   ├── proto/
│   ├── loadtest/
│   └── docs/
├── FReq_05/       Requirement 5: three Laravel instances behind nginx, three workers, shared Redis, k6 distribution tests
│   ├── ECBackend/
│   ├── ECInventory/
│   ├── ECWeb/
│   ├── proto/
│   ├── loadtest/
│   ├── docker/nginx/
│   └── docs/
├── FReq_06/       Requirement 6: Prometheus, Grafana, Alertmanager, Loki, JSON logs, correlation id, admin alerts
│   ├── ECBackend/
│   ├── ECInventory/
│   ├── ECWeb/
│   ├── proto/
│   ├── loadtest/
│   ├── scripts/
│   ├── docker/
│   └── docs/
├── LICENSE        MIT
└── README.md      this file
```

| Folder | Requirement | Contents | Documentation |
|---|---|---|---|
| `FReq_01` | 1. API and security | Layered Laravel API with JWT, roles, cart, orders and emails, plus the Flutter client | [FReq_01/README.md](FReq_01/README.md) |
| `FReq_02_03` | 2. Communication between services, 3. Performance and caching | Laravel API with v1, v2 and v3, Go inventory service, gRPC contract, Redis cache, ETag, read replica, k6 measurements, Docker platform | [FReq_02_03/README.md](FReq_02_03/README.md) |
| `FReq_04` | 4. Asynchronous queues and real-time | Laravel API with `/api/v4/sync` and `/api/v4/async`, RabbitMQ jobs and events, Laravel Reverb WebSocket, Go service publishing `stock.changed`, React client with an admin dashboard, k6 comparison, Docker platform | [FReq_04/README.md](FReq_04/README.md) |
| `FReq_05` | 5. Scalability and load distribution | The platform of requirement 4 as three Laravel instances and three workers behind nginx 1.30.2 (`least_conn`), one shared Redis with locks, one-shot migration, `X-Served-By`, k6 tests for 500 requests over 2 minutes and for a stopped instance, Postman collections for requirements 4 and 5 | [FReq_05/README.md](FReq_05/README.md) |
| `FReq_06` | 6. Monitoring and observability | The platform of requirement 5 with Prometheus metrics, a provisioned Grafana dashboard, three alerts delivered through the log, the admin page, Gmail and Telegram, JSON logs in Loki searchable by one correlation id, masked secrets, routes `/api/v5` and `/api/v6`, four proof scripts, Postman collections for requirements 5 and 6 | [FReq_06/README.md](FReq_06/README.md) |

---

## How the Parts Connect

```text
Flutter app (FReq_01/ECFrontend)
        │   HTTPS / JSON, Bearer JWT
        ▼
 Laravel API (ECBackend)   /api/v1   stock inside Laravel            requirement 1
                           /api/v2   stock in the inventory service  requirement 2
                           /api/v3   cached and conditional reads    requirement 3
        │
        ├── MySQL        users, roles, products, orders
        ├── Redis        catalog cache and runtime flags
        ├── MySQL replica   catalog reads
        └── gRPC + x-api-key
                │
                ▼
        Go inventory service (ECInventory) ── MySQL: stock, reservations
```

Requirement 5 runs that platform as several instances. nginx spreads the requests over three Laravel instances, three workers share the queues, and everything the instances must agree on is kept outside them:

```text
                    +--> app1 --+
browser --> nginx --+--> app2 --+--> MySQL, Redis (cart, locks, cache), RabbitMQ, Go inventory
                    +--> app3 --+
RabbitMQ --> worker1, worker2, worker3
```

Requirement 4 adds `/api/v4/sync` and `/api/v4/async`, RabbitMQ between the API, a queue worker and the Go service, and a Reverb WebSocket server to a React client:

```text
React (Echo) <--WebSocket-- Reverb <-- Laravel API / stock consumer
Laravel API --> RabbitMQ --> queue worker
Go inventory --stock.changed--> RabbitMQ --> Laravel consumer --> Reverb
```

- The three API versions run side by side in the code of `FReq_02_03`, so one request can be compared across versions on the same data.
- The Flutter client works against every version, because v2 and v3 keep the v1 response contract.
- Stock is never cached. Every catalog response reads it live from the inventory service.
- The v4 paths reuse the same controllers. `/api/v4/sync` is the baseline and `/api/v4/async` queues mail and publishes live events.

---

## Features

**Requirement 1: API and security**
- JWT authentication with login lockout, rate limiting, role-based access control and security headers.
- Users, roles, products with image upload, carts, orders, and email notifications.
- Flutter client for customers and administrators.

**Requirement 2: Communication between services**
- Stock management moved to an independent Go service with its own database.
- One gRPC contract shared by both sides, protected by an API key.
- Atomic all-or-nothing reservation, idempotent reservation ids, release exactly once.
- `409` for insufficient stock, `503` with a 2 second deadline when the service is down, release when saving an order fails.

**Requirement 3: Performance and caching**
- Redis cache with versioned keys, TTL and invalidation, `ETag` with `304`, FULLTEXT search, composite indexes, and an optional read replica with a read-your-writes guard.
- Lab API and k6 scripts that measure p50, p95 and p99 before and after each step, and prove that updates appear immediately.

**Requirement 4: Asynchronous queues and real-time**
- Two paths with the same controllers: `/api/v4/sync` without queues and events, `/api/v4/async` with RabbitMQ jobs, retries, dead letter queues and Reverb events.
- The Go inventory service publishes `stock.changed`, and a Laravel consumer broadcasts it to every browser.
- Public and private channels for products, stock, carts and orders, authorized with the same JWT.
- React client with the identity of the Flutter app, an administrator dashboard and a sync against async benchmark.

**Requirement 5: Scalability and load distribution**
- Three Laravel instances and three queue workers from one image, behind nginx 1.30.2 with `least_conn`, a health-checked start order and a one-shot migration service.
- One Redis for the cart, the cache, the locks and the job de-duplication: a mail or a stock event is handled once even with three workers, and a cart is the same on every instance.
- k6 tests: 500 requests over 2 minutes counted per instance, cart consistency, duplicate mail audit, and a run that stops one instance in the middle.
- Postman collections for requirements 4 and 5, and a table of every problem met with its cause and fix.

**Requirement 6: Monitoring and observability**
- Prometheus metrics from every Laravel instance, the Go service and RabbitMQ, and a Grafana dashboard that is provisioned from files with requests per instance, p95, 5xx errors and queue size.
- Three alerts (queue full, 5xx rate, service down), each with the reason for its threshold, delivered through the application log and the admin page, and through Gmail or Telegram when the owner sets them in `.env`.
- JSON logs in Loki, one correlation id from nginx to the worker, secrets masked before a line is written, and four proof scripts.

---

## Quick Start

**Requirement 1**

```bash
cd FReq_01/ECBackend
cp .env.example .env
docker compose up --build
```

**Requirements 2 and 3 with Docker**

```bash
cd FReq_02_03
cp .env.example .env
docker compose up --build
```

The API runs on `http://localhost:8000`. The Docker configuration of requirements 2 and 3 has not been executed yet, see the [Docker guide](FReq_02_03/docs/docker.md).

**Requirements 2 and 3 without Docker**

This is the set-up that was run and verified: PHP, Go and MySQL on Windows. Follow [local-setup.md](FReq_02_03/docs/local-setup.md).

**Requirement 4 with Docker**

```bash
cd FReq_04
cp .env.example .env
docker compose up --build
```

Fill in the empty secrets in `.env` first, see [docker.md](FReq_04/docs/docker.md#start). The client is on `http://localhost:5173`. Without Docker follow [local-setup.md](FReq_04/docs/local-setup.md). The Docker stack of requirement 4 has not been executed yet.

**Requirement 5 with Docker**

```bash
cd FReq_05
cp .env.example .env
docker compose up --build
```

Fill in the empty secrets in `.env` first, see [docker.md](FReq_05/docs/docker.md#start). The client is on `http://localhost:5173` and the API, through nginx, on `http://localhost:8000`. Run the distribution test with `docker compose --profile tools run --rm k6 run /scripts/scale.js`. The Docker stack of requirement 5 has not been executed where it was written, see [verification-status.md](FReq_05/docs/verification-status.md).

**Requirement 6 with Docker**

```bash
cd FReq_06
cp .env.example .env
docker compose up --build -d
```

Fill in the empty secrets in `.env` first, see [docker.md](FReq_06/docs/docker.md#start). Grafana is on `http://localhost:3000`, the admin alert page on `http://localhost:5173/admin/alerts`. The proofs are in [proofs.md](FReq_06/docs/proofs.md). The monitoring stack has not been started in the authoring environment, see [verification-status.md](FReq_06/docs/verification-status.md#requirement-6).

**Flutter client**

```bash
cd FReq_01/ECFrontend
flutter pub get
flutter run --dart-define=API_BASE_URL=http://localhost:8000
```

---

## Demo Accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| User | `user@example.com` | `password` |

---

## Documentation

The [documentation hub](docs/README.md) is the entry point. It explains how to install every tool, how to run each requirement locally and with Docker, every command in one place, every measured result.

| Question | Document |
|---|---|
| Where do I start? | [docs/README.md](docs/README.md) |
| How do I install the tools? | [environment-setup.md](docs/environment-setup.md) |
| What are the environments, variables and ports? | [environments.md](docs/environments.md) |
| What does each tool do? | [tools-reference.md](docs/tools-reference.md) |
| What does each test prove and how do I run it? | [testing-guide.md](docs/testing-guide.md) |
| Where are all operations, commands and results in one place? | [complete-reference.md](docs/complete-reference.md) |
| How do I run requirement 1, 2 and 3, 4, 5 or 6? | [requirement-1.md](docs/requirement-1.md), [requirement-2-3.md](docs/requirement-2-3.md), [requirement-4.md](docs/requirement-4.md), [requirement-5.md](docs/requirement-5.md), [requirement-6.md](docs/requirement-6.md) |
| Which command does what? | [commands.md](docs/commands.md) |
| What was measured and what was not? | [results.md](docs/results.md) |
| Something failed | [troubleshooting.md](docs/troubleshooting.md) |
| What is the idea behind each requirement? | [ideas-and-design.md](docs/ideas-and-design.md) |
| Which problems came up and how were they fixed? | [problems-and-solutions.md](docs/problems-and-solutions.md) |
| How is the whole system designed? | [architecture.md](FReq_02_03/docs/architecture.md) |
| How do I run it with Docker? | [docker.md](FReq_02_03/docs/docker.md) |
| How do I run it without Docker? | [local-setup.md](FReq_02_03/docs/local-setup.md) |
| How do I run the tests? | [testing.md](FReq_02_03/docs/testing.md) |
| How does the Go service prevent overselling? | [ECInventory/README.md](FReq_02_03/ECInventory/README.md) |
| What does the gRPC contract contain? | [proto/README.md](FReq_02_03/proto/README.md) |
| How does the v3 read path work? | [ECBackend/README.md](FReq_02_03/ECBackend/README.md#performance-and-caching-v3) |
| What were the measured results? | [PERFORMANCE.md](FReq_02_03/PERFORMANCE.md#results) |
| What was verified and what was not? | [verification-status.md](FReq_02_03/docs/verification-status.md) |
| Something failed | [troubleshooting.md](FReq_02_03/docs/troubleshooting.md) |
| How does requirement 4 work end to end? | [architecture.md](FReq_04/docs/architecture.md) |
| What happens when a worker or the broker fails? | [reliability.md](FReq_04/docs/reliability.md) |
| How do I run requirement 4? | [local-setup.md](FReq_04/docs/local-setup.md), [docker.md](FReq_04/docs/docker.md) |
| What was verified in requirement 4? | [verification-status.md](FReq_04/docs/verification-status.md) |
| How do three instances share work, and which problems appeared? | [scaling.md](FReq_05/docs/scaling.md) |
| How do I run and read the 500-request test? | [load-testing.md](FReq_05/docs/load-testing.md) |
| What was verified in requirement 5? | [verification-status.md](FReq_05/docs/verification-status.md) |
| What is measured, and which alerts exist? | [monitoring.md](FReq_06/docs/monitoring.md), [alerting.md](FReq_06/docs/alerting.md) |
| How do I trace one request through the logs? | [logging-and-tracing.md](FReq_06/docs/logging-and-tracing.md) |
| How do I prove requirement 6? | [proofs.md](FReq_06/docs/proofs.md) |
| What was verified in requirement 6? | [verification-status.md](FReq_06/docs/verification-status.md) |

---

## Tech Stack

| Layer | Technology |
|---|---|
| API | Laravel 12, PHP 8.2+, `tymon/jwt-auth`, `spatie/laravel-permission`, `grpc/grpc` |
| Inventory service | Go 1.24, gRPC, protobuf, `database/sql` with MySQL |
| Data | MySQL 8 (primary, replica, inventory), Redis 7 |
| Messaging | RabbitMQ 3.13, Laravel Reverb |
| Web | React 18, TypeScript, Vite, TanStack Query, Laravel Echo |
| Mobile | Flutter 3.44, Dart 3.12, `flutter_bloc`, `dio` |
| Tooling | Docker Compose, PHPUnit, Go test, k6, Postman |

---

## Repository Rules

- Never commit a `.env` file. Only `.env.example` files with development values are committed.
- Generated code (`gen/`, `vendor/`) is not committed.
- Source code contains no comments. Intent is expressed through names and structure, and explanations live in the documentation.

---

## License

This project is released under the [MIT License](LICENSE).
