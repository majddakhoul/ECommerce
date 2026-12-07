# Alerting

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

**ملخص بالعربية.** يشرح هذا الملف ثلاثة تنبيهات (امتلاء الطابور، ارتفاع أخطاء 5xx، سقوط خدمة) ولماذا اخترنا كل عتبة. يصل التنبيه دائماً إلى السجل وإلى صفحة الأدمن، وإلى Gmail أو Telegram إذا وضعت البيانات في ملف .env. أي قيمة فارغة لا تكسر شيئاً.

A chart is only useful if somebody is looking at it. An alert is the system tapping you on the shoulder. This page describes the three alerts the platform has, why each one fires at the number it does, and how the message reaches a person. The numbers behind the alerts come from [monitoring.md](monitoring.md). A way to see the whole chain working is in [proofs.md](proofs.md#proof-2-stop-a-service-and-see-the-alert).

## Contents

- [The three alerts](#the-three-alerts)
- [Why these thresholds](#why-these-thresholds)
- [Delivery channels](#delivery-channels)
- [Alertmanager configuration](#alertmanager-configuration)
- [Gmail set-up](#gmail-set-up)
- [Mailpit set-up (default)](#mailpit-set-up-default)
- [Telegram set-up](#telegram-set-up)
- [Admin alert feed](#admin-alert-feed)
- [Webhook contract](#webhook-contract)
- [When something fails](#when-something-fails)

## The three alerts

The rules are in [`docker/prometheus/alerts.yml`](../docker/prometheus/alerts.yml). Each rule has a line called `reason_for_threshold` right next to its number, and that line is also shown on the dashboard and in the admin page, so whoever reads the alert also reads why it exists.

| Alert | It fires when | For how long | How serious |
| --- | --- | --- | --- |
| `ServiceDown` | A target stops answering Prometheus | 30 seconds | critical |
| `HighServerErrorRate` | More than 5% of an instance's requests end in a 5xx error, and that instance is handling more than 0.05 requests per second | 1 minute | critical |
| `QueueBacklogGrowing` | More than 100 messages are waiting in RabbitMQ | 2 minutes | warning |

## Why these thresholds

Thresholds are easy to pick badly, so here is the thinking behind each one.

**`ServiceDown`, 30 seconds.** Prometheus visits every 5 seconds, so 30 seconds means six visits in a row failed. A single slow answer, or a container that restarts in a few seconds, never gets there. A stopped service always does, and the logs of the last minutes are still easy to read when somebody opens the alert.

**`HighServerErrorRate`, 5% for a minute.** In normal use this platform should return no 5xx at all. Five percent for a whole minute therefore means real customers are failing, not one request that was retried. The extra condition about 0.05 requests per second is there for quiet moments: an instance that receives only three requests a minute would show 33% after a single error and ring for nothing.

**`QueueBacklogGrowing`, 100 messages for 2 minutes.** Three workers take the mail jobs about as fast as orders create them, so the waiting count normally stays close to zero. A hundred messages is roughly what one full run of the mail audit in [load-testing.md](load-testing.md) leaves waiting at once (51 orders and 102 mails). If the count stays above that for two minutes, the workers have stopped or are stuck, which is different from a burst that is passing.

These values come from the load tests of this repository and not from real production traffic, which does not exist yet. Treat them as a sensible start, and change them when real numbers arrive. That is exactly why every rule keeps its reason beside it.

## Delivery channels

An alert can reach you in four ways. The first two always work and need no secret. The last two switch on only when you give them credentials.

| Channel | What you see | Where to look |
| --- | --- | --- |
| The application log | A JSON line saying `alert firing` (level critical or warning) or `alert resolved` (level info), with the alert name, the instance and the reason | The Grafana panel `Alert log written by the application`, or `docker compose logs app1` |
| The admin dashboard | The page `/admin/alerts` of the web client and a small summary on the admin home page. It refreshes every 5 seconds. Grafana also has a table called `Alerts firing now` | `http://localhost:5173/admin/alerts`, or the API `GET /api/v6/{mode}/admin/alerts` |
| Gmail | An email for each critical alert, and one more when it recovers | The inbox of the recipient |
| Telegram | A chat message for every alert | The chat |

All four follow one path. Prometheus decides that a rule is broken and tells Alertmanager. Alertmanager always calls the Laravel webhook and, when configured, also Gmail and Telegram. Laravel checks the call, writes the log line and keeps the alert in a short list that the admin page reads.

```text
Prometheus --> Alertmanager --+--> Laravel webhook --> log line --> Loki --> Grafana
                              |                    +-> short list --> /admin/alerts
                              +--> Mailpit by default, or Gmail (critical and warning)
                              +--> Telegram (optional)
```

## Alertmanager configuration

No file with secrets is committed. When the Alertmanager container starts, [`entrypoint.sh`](../docker/alertmanager/entrypoint.sh) runs [`render-config.sh`](../docker/alertmanager/render-config.sh), which writes the real configuration to `/tmp/alertmanager.yml` using the values in `.env`.

| Variable | If it is empty | If it is set |
| --- | --- | --- |
| `ALERT_WEBHOOK_TOKEN` | The webhook answers 503 and refuses every call | Alertmanager sends it as a Bearer token and Laravel compares it in constant time |
| `ALERT_EMAIL_TO` and the mail host | No email receiver is created | With `ALERT_SMTP_HOST=mailpit:1025` (the default) the address alone is enough and alerts are mailed to Mailpit. With any other host, `ALERT_SMTP_USER` and `ALERT_SMTP_PASSWORD` are required as well. Critical and warning alerts are mailed |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | No Telegram receiver is created | Every alert is sent. The chat id must be a number, otherwise the receiver is skipped |

A receiver is created only when all of its values are present. An empty or half-filled set can never produce a receiver with blank credentials, which would stop Alertmanager from starting. The generator was checked with five combinations: nothing set, email only, Telegram only, both, and a chat id that is not a number.

## Gmail set-up

1. Turn on 2-Step Verification for the Gmail account. Without it Google does not offer app passwords.
2. In the Google account, create an app password called `ecommerce-alerts`. Google shows 16 characters once. Copy them.
3. Put the values in the local `.env` of `FReq_06` and nowhere else:

```env
ALERT_SMTP_HOST=smtp.gmail.com:587
ALERT_SMTP_REQUIRE_TLS=true
ALERT_SMTP_USER=your.account@gmail.com
ALERT_SMTP_PASSWORD=abcdefghijklmnop
ALERT_EMAIL_TO=recipient@example.com
```

4. Recreate the container so that the configuration is written again:

```powershell
docker compose up -d --force-recreate alertmanager
```

5. Run [proof 2](proofs.md#proof-2-stop-a-service-and-see-the-alert). A critical mail should arrive within about two minutes.

`.env` is listed in `.gitignore` and must never be committed. If an app password was ever pasted into a file, a chat or an archive, delete it in the Google account and create a new one, because anyone who holds it can send mail as that account.

## Mailpit set-up (default)

Mailpit is a local mailbox that receives mail and sends nothing outward. It is part of the Compose file and always starts, so alert mail works without any account. The defaults of [.env.example](../.env.example) point to it:

```env
ALERT_SMTP_HOST=mailpit:1025
ALERT_SMTP_REQUIRE_TLS=false
ALERT_EMAIL_FROM=alerts@ecommerce.local
ALERT_EMAIL_TO=admin@ecommerce.local
MAIL_MAILER=smtp
```

Open `http://localhost:8025` and run [proof 2](proofs.md#proof-2-stop-a-service-and-see-the-alert). The proof ends by asking Mailpit for mails that mention `ServiceDown` and prints how many arrived. Order mails use the same mailbox.

If `docker compose logs alertmanager` does not list `email` among the channels, the `.env` in use was copied before these lines existed. Compare it with `.env.example`, add the lines that are missing and run `docker compose up -d --force-recreate alertmanager`. Every alert also reaches the admin page and the log, because the Laravel receiver is always the last route.

## Telegram set-up

Create a bot with BotFather and copy its token. Send any message to the bot, then open `https://api.telegram.org/bot<token>/getUpdates` and read the numeric chat id. Put `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` in `.env` and recreate the container as above.

## Admin alert feed

| What | Detail |
| --- | --- |
| Read | `GET /api/v6/{mode}/admin/alerts?limit=50`, administrators only. `data.firing` holds the alerts that are still active, `data.recent` is the history with the newest first |
| Clear | `DELETE /api/v6/{mode}/admin/alerts`, administrators only |
| Where it is kept | In the application cache, which is Redis in the containers. It keeps the last `ALERTS_KEEP` alerts (100) and uses a lock so three instances can write at once without losing entries |
| In the web client | The `Alerts` page in the admin menu and a summary on the admin home page, refreshed every 5 seconds. The code is in `ECWeb/src/Domain/UseCases/Alerts` and `ECWeb/src/Presentation/Pages/Admin/AlertsAdminPage.tsx` |

## Webhook contract

`POST /api/v6/alerts/webhook` with the header `Authorization: Bearer <ALERT_WEBHOOK_TOKEN>`. The body is the normal Alertmanager webhook payload. Each alert needs `status` (`firing` or `resolved`) and `labels.alertname`. Optional fields are `annotations` (`summary`, `reason_for_threshold`), `startsAt`, `endsAt` and `fingerprint`. At most 100 alerts per call. A wrong token gives 401, a missing server token gives 503, and a malformed body gives 422.

## When something fails

| Situation | What happens |
| --- | --- |
| Laravel is down when an alert fires | Alertmanager retries the webhook. Gmail and Telegram do not depend on Laravel |
| Gmail refuses the password | The email receiver fails and retries. The log and the admin page still work |
| Alertmanager restarts | Prometheus sends the active alerts again at its next check |
| The cache is cleared | The admin list is emptied, and it fills again at the next notification. Prometheus and Alertmanager still hold the truth |

The tests are `AlertWebhookTest`, `VersionedRoutesTest` and the web tests in `ECWeb/src/tests/alerts.test.ts`, described in [testing.md](testing.md#requirement-6). Problems with delivery are in [troubleshooting.md](troubleshooting.md#requirement-6).
