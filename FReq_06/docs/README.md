# Documentation index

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

**ملخص بالعربية.** فهرس وثائق الطلب السادس. كل ملف مرتبط بالباقي، والترتيب المقترح للقراءة في الأسفل.

This folder holds the cross-cutting documentation of requirement 6, which includes everything that requirements 4 and 5 introduced. Each component also has its own README next to its code.

## Start here

| Goal | Document |
| --- | --- |
| Learn every tool, environment variable and test of the whole project | [tools-reference](../../docs/tools-reference.md), [environments](../../docs/environments.md), [testing guide](../../docs/testing-guide.md) |
| Understand what is measured and what the dashboard shows | [monitoring.md](monitoring.md) |
| Read the three alerts, the reason for each threshold, and how an alert reaches a person | [alerting.md](alerting.md) |
| Set up Gmail or Telegram alerts | [alerting.md](alerting.md#gmail-set-up) |
| Understand the JSON logs, the correlation id and the masking of secrets | [logging-and-tracing.md](logging-and-tracing.md) |
| Run the demonstrations | [proofs.md](proofs.md) |
| Find a command and what it does | [commands.md](commands.md) |
| Look up any environment variable | [configuration.md](configuration.md) |
| Check each point of the requirement against its implementation | [compliance.md](compliance.md) |
| See exactly what was run and what was not | [verification-status.md](verification-status.md) |
| Read the first real run on Docker: commands, results, defects found | [run-log.md](run-log.md) |
| See all operations, commands and results of the six requirements together | [complete-reference.md](../../docs/complete-reference.md) |
| Fix a problem | [troubleshooting.md](troubleshooting.md) |
| Run every test | [testing.md](testing.md) |
| Understand how the pieces fit together | [architecture.md](architecture.md) |
| Run the platform with Docker or without | [docker.md](docker.md), [local-setup.md](local-setup.md) |
| Understand scaling, queues and reliability from requirements 4 and 5 | [scaling.md](scaling.md), [reliability.md](reliability.md), [realtime.md](realtime.md), [load-testing.md](load-testing.md) |
| Review the security design | [security.md](security.md) |

## Component documents

| Component | Document |
| --- | --- |
| Laravel API, metrics, alerts, logging | [ECBackend/README.md](../ECBackend/README.md) |
| Go inventory service | [ECInventory/README.md](../ECInventory/README.md) |
| React web client, alert page | [ECWeb/README.md](../ECWeb/README.md) |
| gRPC and event contracts | [proto/README.md](../proto/README.md) |
| k6 scenarios | [loadtest/README.md](../loadtest/README.md) |
| Postman collections of requirements 1 to 6 | [ECBackend/README.md](../ECBackend/README.md#postman-collection) |
| Repository documentation hub | [docs/README.md](../../docs/README.md), [requirement-6.md](../../docs/requirement-6.md) |

## Reading order for a reviewer

1. [monitoring.md](monitoring.md) for what is observed.
2. [alerting.md](alerting.md) for the thresholds and their reasons.
3. [logging-and-tracing.md](logging-and-tracing.md) for the logs and the id.
4. [proofs.md](proofs.md) to reproduce the evidence.
5. [compliance.md](compliance.md) and [verification-status.md](verification-status.md) for the matrix and its limits.

## Conventions

- Commands are written for PowerShell on Windows unless the block is marked `bash`.
- Every command block can be copied and run as it is, from the folder named in the sentence above it.
- Code blocks contain no comments. Explanations are in the text around them.
- Secrets are never written in documents. They live in `.env`, which is not committed.
