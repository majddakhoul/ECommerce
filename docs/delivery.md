# Delivery

> Part of the [ECommerce](../README.md) repository. Back to the [documentation index](README.md).

[Repository](../README.md) · [Documentation index](README.md) · [Environment setup](environment-setup.md) · [Requirement 1](requirement-1.md) · [Requirements 2 and 3](requirement-2-3.md) · [Requirement 4](requirement-4.md) · [Requirement 5](requirement-5.md) · [Requirement 6](requirement-6.md) · [Commands](commands.md) · [Results](results.md) · [Troubleshooting](troubleshooting.md) · [Delivery](delivery.md) · [Complete reference](complete-reference.md)

How to publish the work, what to check before and what to hand in. The repository is `https://github.com/majddakhoul/ECommerce.git`. Work is published on the branch `checkout` and merged into `master` through a pull request, so that `master` always holds a finished requirement.

## Before publishing

1. Rotate every secret that was ever shared outside your machine: the Gmail app password (delete the old one in the Google account and create a new one), `APP_KEY` and `JWT_SECRET`. See [environment-setup.md](environment-setup.md#secrets).
2. Make sure no `.env` file is staged. The root `.gitignore` ignores `.env` and `.env.*` and keeps `.env.example`. Check it:

```powershell
git status --short
```

```powershell
git ls-files | Select-String "(^|/)\.env$"
```

The second command must print nothing.

3. Run the checks of the requirement that changed:

```powershell
php artisan test
```

from `FReq_06/ECBackend`, and the stack with `docker compose up --build` from `FReq_06`, see [requirement-6.md](requirement-6.md).

## Publish

The delivery of requirement 6 is the set of files that belong in the repository, and nothing else. It contains no `.env`, no `node_modules`, no `vendor` and no build output.

1. Clone the repository once, or open your existing clone:

```powershell
git clone https://github.com/majddakhoul/ECommerce.git
```

2. Create the branch for the work:

```powershell
git checkout -b checkout
```

3. Copy the delivered files over the clone, keeping the same relative paths. They are the folder `FReq_06`, the changes in `FReq_05` (the `v5` route group, the v5 Postman collection, the client and k6 base path) and the files of the folder `docs` and of the root `README.md`.

4. Check that nothing secret is staged:

```powershell
git status --short
```

```powershell
git ls-files | Select-String "(^|/)\.env$"
```

The second command must print nothing.

5. Commit in small steps and push:

```powershell
git add -A
```

```powershell
git commit -m "feat(observability): add metrics, alerts, structured logs and the admin alert page"
```

```powershell
git push origin checkout
```

6. Open the repository on GitHub, choose the branch `checkout`, and create a pull request into `master`.

The commit chain that was used while building the work, one concern per commit, can be replayed from a `git bundle` when one is delivered with the files.

## Commit messages

One line, a type, an optional scope, then what the commit does in the present tense.

| Type | Use |
| --- | --- |
| `feat` | New behaviour |
| `fix` | A defect fixed |
| `test` | Tests, k6 scripts and Postman collections |
| `build` | Docker, compose and nginx |
| `docs` | Documentation |
| `chore` | Everything else |

Examples: `feat(backend): add the atomic once guard for shared work`, `build(compose): run three instances, three workers and nginx`, `docs: add the repository documentation hub`.

## Pull request

Title: `Requirement 6: monitoring and observability`. The body states what was added, how to run it, and the evidence:

| Section | Content |
| --- | --- |
| What | Prometheus metrics, a provisioned Grafana dashboard, three alerts with reasons, delivery through the log, the admin page and optional Gmail and Telegram, JSON logs with one correlation id, masked secrets, routes `v5` and `v6`, Postman collections for requirements 5 and 6 |
| Run | `docker compose up --build -d` from `FReq_06`, then the proof scripts of [requirement-6.md](requirement-6.md#prove-it) |
| Evidence | The table of [results.md](results.md#requirement-6): 240 Laravel tests, 33 web tests, Go tests without network, static checks |
| Not shown | The list in [results.md](results.md#requirement-6) and [verification-status.md](../FReq_06/docs/verification-status.md#requirement-6) |

## What to hand in

| Item | Where |
| --- | --- |
| The repository link and the pull request | GitHub |
| The documentation entry point | [docs/README.md](README.md) and [FReq_06/docs/README.md](../FReq_06/docs/README.md) |
| The Postman collections | [FReq_06/ECBackend/postman](../FReq_06/ECBackend/postman) |
| The k6 scripts and the result files | [FReq_06/loadtest](../FReq_06/loadtest/README.md) and [FReq_06/scripts](../FReq_06/scripts) |
| Screenshots | Below |

## Screenshots

Take these from the running stack. They are the visible proof of the claims in [results.md](results.md).

| Screenshot | How to get it |
| --- | --- |
| The stack healthy | `docker compose ps` |
| The dashboard under load | Grafana, `ECommerce - Is the system OK?`, during [proof 1](../FReq_06/docs/proofs.md#proof-1-load-with-the-dashboard) |
| The alert | The admin page `/admin/alerts` and the end of proof 2 showing `PASS` |
| The mail | The inbox, when Gmail is configured. Hide the address if the screenshot is shared |
| One request traced | The end of proof 3 with four `found` lines, or the tracing dashboard |
| No secret in the logs | The end of proof 4 with zero hits |
| Tests | `php artisan test` ending with 240 tests passed |

## After the merge

```powershell
git checkout master
```

```powershell
git pull origin master
```

The branch `checkout` can be kept for the next requirement.
