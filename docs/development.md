# Development guide

Everything runs through the `Makefile` at the repository root, which drives
`docker compose --file docker/docker-compose.yml --env-file .env`.
Bootgly servers require Linux, so the API always runs in Docker.

## Start

```bash
make go        # .env, Composer install, Postgres, migrations, dev user, API and web
make go-hard   # full reset: drops the database and web volumes first (deletes local data)
```

| Service | Container | URL |
| --- | --- | --- |
| Web (Next.js dev server) | `web` | http://localhost:3000 |
| API (Bootgly) | `api` | http://localhost:8787 |
| Postgres | `db` | localhost:55432 (`dearyou` / `dearyou`) |

Ports and credentials come from `.env` (template: `.env.example`).

## IDE navigation

Both startup targets copy PHP sources from the running API image into the Git-ignored
`.bootgly-ide/` directory for local indexing. The copy is skipped when the Docker image ID
is unchanged. Treat this directory as generated. Run `make ide-sync` with the API running
to check for updates without restarting the stack.

## Dev user

`make go` runs the seeders (`make db-seed`, idempotent), so you can sign in right away:

- **Web**: http://localhost:3000/entrar with `SEED_USER_EMAIL` / `SEED_USER_PASSWORD` from `.env`
  (default `lucas@dearyou.local` / `segredo-forte-1`).
- **Bruno**: environment `local`, run **Dev user → 01 Login**; it stores the tokens for every other request.

The seeder (`backend/database/seeders/001_dev_user.php`) goes through the `CreateAccount` use case and never
runs with `APP_ENV=production`.

## Everyday targets

```bash
make down         # stop everything
make restart      # restart the API (reload PHP code)
make logs         # follow every container (make log = API, make log-web = web)
make sh           # shell in the API container (make sh-web, make db-sh for psql)
make db-migrate   # run migrations (make db-rollback to roll back)
make db-seed      # create the dev user (idempotent)
make setup        # composer install + autoload (after changing composer.json or a PSR-4 mapping)
make npm-install  # reinstall the web dependencies inside the container
```

## Tests

```bash
make test-all     # everything below, in order
make lint         # Bootgly linter (make lint-web = ESLint)
make test         # native Bootgly suite, Unit + E2E on dearyou_test (make test 1 = Unit only)
make test-web     # Vitest
make test-bruno   # Bruno collection against the running API
make test-e2e     # Playwright on the host against the running API
```

## Feature flow (GitHub Projects)

Specs live in the [**Dear You** project](https://github.com/users/sahdoio/projects/9), one issue labeled `spec`
per feature:

1. Open an issue from the **Feature spec** template (title `Spec ###: <name>`): summary, user stories,
   requirements, success criteria.
2. Fill in the implementation plan and the task checklist in the same issue.
3. Branch `###-short-name`, move the item to *In Progress*, tick tasks as they land.
4. The PR says `Closes #<issue>`; merging moves the item to *Done*.

Principles in [`constitution.md`](constitution.md); API contract in [`openapi.yaml`](openapi.yaml).
