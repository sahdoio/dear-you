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

Requirements: Docker, Node 20+. (Bootgly servers require Linux — on macOS the API always runs in Docker.)

```bash
cp .env.example .env
sed -i '' "s/^AUTH_JWT_SECRET=$/AUTH_JWT_SECRET=$(openssl rand -hex 32)/" .env   # Linux: sed -i
docker compose up -d                 # Composer autoload + Postgres + API at http://localhost:8787
cd apps/web && npm install && npm run dev   # front end at http://localhost:3000
```

## Tests

```bash
docker compose run --rm api-test                          # native Bootgly suite (Unit + E2E)
cd bruno/dear-you && npx @usebruno/cli run --env local    # Bruno collection against the local API
docker compose run --rm --entrypoint bootgly api lint check
cd apps/web && npm test                                   # Vitest (validation, problems, tokens)
cd apps/web && npm run test:e2e                           # Playwright against the real stack (API up)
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
