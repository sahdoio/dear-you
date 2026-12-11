# Dear You

> An agentic journal that talks with you.

Dear You monorepo — API in [Bootgly](https://github.com/bootgly/bootgly) (PHP 8.4, native async HTTP
server) and a Next.js front end, built with [GitHub Spec Kit](https://github.com/github/spec-kit).

| Folder | What it is |
| --- | --- |
| `apps/api` | Bootgly project `DearYou` (JSON API) |
| `apps/web` | Next.js (React + TypeScript + Tailwind) |
| `specs/` | Spec Kit specs — `001-user-auth` is the current module |
| `.specify/` | Spec Kit constitution, templates and scripts |
| `bruno/dear-you` | [Bruno](https://www.usebruno.com/) collection for the API |
| `infra/` | Bootgly registry, Postgres init, PHP tweaks |

## Running

Requirements: Docker, `make`, Node 20+ (only for Playwright and Bruno, which run on the host).
Bootgly servers require Linux, so the API always runs in Docker.

```bash
make go        # .env (with a generated JWT secret), Composer autoload, Postgres, migrations, API and web
```

| Service | URL |
| --- | --- |
| Web (Next.js dev server, container `web`) | http://localhost:3000 |
| API (Bootgly, container `api`) | http://localhost:8787 |
| Postgres | localhost:55432 (`dearyou` / `dearyou`) |

**Dev user** — `make go` runs the seeders (`make db-seed`, idempotent), so you can sign in right away on the
web app and in Bruno (**Dev user → 01 Login** stores the tokens for every other request). Credentials:
`SEED_USER_EMAIL` / `SEED_USER_PASSWORD` in `.env` (default `lucas@dearyou.local` / `segredo-forte-1`). The
seeder goes through the `CreateAccount` use case and never runs with `APP_ENV=production`.

`make` alone lists every target. The most used ones:

```bash
make go-hard      # full reset: drops the database and web volumes, then starts from scratch
make down         # stop everything
make restart      # restart the API (reload PHP code)
make logs         # follow every container (make log = API, make log-web = web)
make sh           # shell in the API container (make sh-web, make db-sh for psql)
make db-migrate   # run migrations (make db-rollback to roll back)
make db-seed      # create the dev user (idempotent)
make setup        # regenerate the Composer autoload after adding a PSR-4 mapping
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

## Web — auth screens (`specs/003-web-auth`)

`/cadastro`, `/entrar` and the protected area `/diario`. BFF pattern: Server Actions talk to the API and store
the tokens in httpOnly cookies (`dy_access`, `dy_refresh`); `src/proxy.ts` guards routes and renews the session
via the refresh token. The browser never talks to the API or sees tokens.

## API v1 — Authentication

| Method | Route | |
| --- | --- | --- |
| POST | `/v1/auth/register` | creates account + tokens |
| POST | `/v1/auth/login` | access (JWT, 15 min) + refresh (rotating, 30 days) |
| POST | `/v1/auth/refresh` | rotation; reuse ⇒ revokes all sessions |
| POST | `/v1/auth/logout` | ends the device's session |
| GET | `/v1/auth/me` | profile (Bearer) |
| GET | `/health` | healthcheck |

Full contract: [`specs/001-user-auth/contracts/openapi.yaml`](specs/001-user-auth/contracts/openapi.yaml).
Errors follow RFC 9457 (`application/problem+json`) with a stable `code`.

## Development flow (Spec Kit)

`/speckit-specify` → `/speckit-plan` → `/speckit-tasks` → `/speckit-implement`. Principles in
[`.specify/memory/constitution.md`](.specify/memory/constitution.md).
