# Dear You

> An agentic journal that talks with you.

Dear You monorepo — API in [Bootgly](https://github.com/bootgly/bootgly) (PHP 8.5, native async HTTP
server) and a Next.js front end. Specs and planning live in the
[Dear You GitHub Project](https://github.com/users/sahdoio/projects/9).

| Folder | What it is |
| --- | --- |
| [`backend/`](backend) | The Bootgly project `DearYou` (JSON API) — only the project; the framework comes from the official kit image |
| [`frontend/`](frontend) | The Next.js app (React + TypeScript + Tailwind) |
| [`docker/`](docker) | `docker-compose.yml`, Bootgly project registry, Postgres init, PHP tweaks |
| [`docs/`](docs) | Development guide, architecture, API reference and contract, constitution |
| [`bruno/dear-you`](bruno/dear-you) | [Bruno](https://www.usebruno.com/) collection for the API |

## Quick start

Requirements: Docker, `make`, Node 20+ (only for Playwright and Bruno, which run on the host).

```bash
make go
```

It creates `.env` (with a generated JWT secret), then starts Postgres, runs the migrations, seeds the dev user
and starts the API (http://localhost:8787) and the web app (http://localhost:3000). Sign in with
`lucas@dearyou.local` / `segredo-forte-1`. `make` alone lists every target.

## Documentation

- [Development guide](docs/development.md) — make targets, services, dev user, tests
- [Asynchronous HTTP and PostgreSQL](docs/bootgly-async.md) — Fibers, connection pools and transaction boundaries
- [Architecture](docs/architecture.md) — repository layout, backend modules and layers, front-end BFF
- [API reference](docs/api.md) — endpoints and error format
- [Specs](https://github.com/users/sahdoio/projects/9) — one `spec` issue per feature (GitHub Projects)
- [Constitution](docs/constitution.md) and [agent guide](AGENTS.md) — the rules every change follows
