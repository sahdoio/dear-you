# Dear You — Agent Guide

Instructions for any coding agent working in this repository (Claude Code, Codex, Cursor, …).
The binding rules live in `docs/constitution.md`; this file is the operational summary.

## Repository layout

`backend/` (Bootgly project only), `frontend/` (Next.js), `docker/` (compose + infra), `docs/` (guides, constitution,
OpenAPI contract), `bruno/` (API collection). Specs live in GitHub issues, not in the repository. Keep each top-level folder self-contained: nothing in
`backend/` imports from `frontend/` or vice versa; they only meet through the API contract `docs/openapi.yaml`.

## Ground rules

1. **English only.** Code, comments, docs, specs, commit messages and PR descriptions are written in English.
   Only end-user-facing product copy follows the product locale.
2. **Spec-driven on GitHub Projects.** Every feature starts as a `spec` issue (template *Feature spec*) in the
   **Dear You** project (<https://github.com/users/sahdoio/projects/9>): spec → plan → tasks in the issue, branch
   `###-short-name`, PR with `Closes #<issue>`. See the `dear-you-specs` skill for the `gh` commands.
3. **Modular Clean Architecture with use cases** in `backend` (`modules/<Module>/{Domain,App,Infra}`) — see below and the `dear-you-architecture` skill.
4. **No secrets in git.** Secrets come from `.env` (gitignored) and environment variables only.

## API architecture (`backend`)

Pragmatic Clean Architecture / ports and adapters, **organized in modules**, each with three layers. Modules
are not strict DDD bounded contexts — limited, explicit coupling between them is fine.

```text
backend/
├── modules/
│   ├── Shared/                    # cross-module kernel (same layers; e.g. App/Http/Controller base)
│   └── <Module>/                  # e.g. Auth, Diary
│       ├── Domain/                # entities and value objects (anemic), failure enums
│       │   └── Ports/             # interfaces: repositories, gateways, other resources
│       ├── App/
│       │   ├── UseCases/          # business rules — one class per use case, single public execute()
│       │   └── Http/              # delivery: Controllers, Resources (presenters)
│       └── Infra/                 # adapters implementing the module's ports
├── router/  configs/  database/  tests/
```

- `modules/` is lowercase on disk but the namespace stays `DearYou\Modules\…`: Composer PSR-4 maps it
  (`backend/composer.json`). The kit image has no Composer, so the one-shot `composer` service in
  `docker/docker-compose.yml` runs `composer install` (from `composer.lock`) before `api` / `api-test` start, and Bootgly loads
  `vendor/autoload.php` on boot. Below `modules/`, folder names match the namespace exactly (PascalCase).
- Inside a module, dependencies point inward: `Infra → App → Domain`. `Domain` imports no other layer.
- **Only use cases access persistence or other resources**, and only through ports. Adapters live in `Infra/`.
- End controller class names with `Controller` and match the filename (e.g. `SessionsController.php`).
- Use lower camel case for controller parameters and local variables, including objects (`$request`, `$response`).
- Controllers parse and validate input, run one use case inside `$database->transact(...)`, then translate the
  result (domain value or failure enum) into HTTP / RFC 9457 problems.
- **Dependency injection (PHP-DI).** Nobody builds services with `new`: type-hint them. Routes use
  `DearYou\Modules\Shared\App\Http\Action`, which resolves the parameters of the controller action (use cases,
  presenters, `Shared\Infra\Database`, `Request`, `Response`) and all of their dependencies, from a container
  opened per request. It also runs the action as deferred work, so controllers never call `$response->defer()`
  for that. Adapters take `Shared\Infra\Database` and read the open transaction from `$Database->Transaction`.
  Bind each port in `modules/<Module>/Infra/Definitions.php` (registered in `Container::MODULES`); concrete
  classes need no binding. No container in `Domain/` or `App/UseCases/`.
- Another module is reached through its `Domain` types, ports or use cases — never its `Infra`.
- Bootgly coupling is fine in `Infra/` and `App/Http/`. `Domain/` and `App/UseCases/` avoid Bootgly I/O
  (`Bootgly\ADI\Databases`, `Bootgly\WPI`); side-effect-free utilities are acceptable.
- Every use case gets unit tests with in-memory fakes of its ports; every route gets an E2E case and a Bruno request.

## Local stack — use `make`

- `make go` brings everything up (`.env`, Composer install, Postgres, migrations, API on :8787, web on :3000).
  `make` lists every target; prefer them over raw `docker compose` commands.
- Definition of done for any change: `make test-all` green (lint, native suite, Vitest, Bruno, Playwright).
- `make go-hard` drops the database volume — never run it without the user's OK (it deletes local data).

## Bootgly

- Read [Asynchronous HTTP and PostgreSQL](docs/bootgly-async.md) before changing database access,
  transactions or outbound HTTP. Preserve non-blocking waits and release transactions before external calls.

- `backend` is a Bootgly project mounted into the official kit image (`bootgly/bootgly.kit:1.5.4`) as
  `projects/DearYou`. Kit rules: `docker compose run --rm --entrypoint sh api -c 'cat /bootgly/Bootgly/Bootgly/commands/templates/projects/.agents/rules/*.md'`.
- Never guess Bootgly signatures: read the pinned source under `/bootgly/Bootgly/` in the image.
- Commands run in the container: `docker compose run --rm --entrypoint bootgly api <cmd>`.
- API definition of done: `make lint` clean, `make test` green, `make test-bruno` green.

## Web (`frontend`)

Next.js 16 — read `frontend/AGENTS.md` first (version-specific docs in `node_modules/next/dist/docs/`).
Tokens stay server-side (BFF + httpOnly cookies). It runs in the `web` container (`node:22-slim`; its
`node_modules` live in a Docker volume, separate from the host's). Definition of done: `make lint-web`,
`make test-web`, `make test-e2e` green, plus `npm run build`.
