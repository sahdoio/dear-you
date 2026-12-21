# Architecture

## Repository layout

```text
dear-you/
├── backend/        # Bootgly project "DearYou" — mounted into the kit image at /bootgly/projects/DearYou
├── frontend/       # Next.js app
├── docker/         # docker-compose.yml + bootgly/ (project registry), php/ (ini), postgres/ (init SQL)
├── docs/           # this documentation, constitution.md, openapi.yaml (API contract)
├── bruno/          # Bruno collection for the API
├── Makefile        # the entry point for every local task (make go)
├── .github/        # issue template for specs
└── AGENTS.md, CLAUDE.md, .claude/    # agent rules and skills
```

`backend/` holds only the project: the framework comes from the official `bootgly/bootgly.kit` image, so
upgrading Bootgly means changing the image tag in `docker/docker-compose.yml`.

## Backend — modular Clean Architecture

```text
backend/
├── DearYou.Project.php        # boot: Web\App + middleware stack
├── modules/                   # namespace DearYou\Modules\ (Composer PSR-4)
│   ├── Shared/                # cross-module kernel (controller base, Action, DI container, Database, config access)
│   └── Auth/
│       ├── Domain/            # entities/value objects (anemic), Failure enum, Ports/ (interfaces)
│       ├── App/UseCases/      # business rules — one class per use case, single execute()
│       ├── App/Http/          # controllers, resources, failure → RFC 9457 mapping
│       └── Infra/             # adapters (PostgreSQL, JWT + Trust), Definitions.php (port → adapter bindings)
├── configs/  database/{migrations,seeders}/  router/  tests/{Unit,E2E}/
```

- Only use cases touch persistence and other resources, always through ports implemented in `Infra/`.
- Controllers parse and validate input, run one use case inside a transaction, then translate the result into HTTP.
- Expected business outcomes are returned as `Failure` enum cases, so side effects (e.g. revoking every session
  on refresh token reuse) commit before the error response.

### Dependency injection

Type-hint what an action needs; [PHP-DI](https://php-di.org/) builds it, with its whole dependency tree:

```php
public function show (Request $request, Response $response, Database $database, ShowProfile $showProfile, Users $users): Response
{
   // ...
   $result = $database->transact(static fn () => $showProfile->execute($user));
   // ...
}
```

| Piece | Role |
| --- | --- |
| `Shared/App/Http/Action` | Route handler. Defers the request and calls the controller action through the container. |
| `Shared/Infra/Container::open()` | Opens one container per request (or CLI run, e.g. a seeder). |
| `Shared/Infra/Database` | `transact()` runs work in one transaction; adapters read the open one from `$Transaction`. |
| `<Module>/Infra/Definitions` | Port → adapter bindings, registered in `Container::MODULES`. |

`GET /v1/status` is the smallest complete example (`modules/Status`): it crosses every layer and reads the
database clock, so a 200 proves that routing, injection and the database work.

Only ports and constructors with scalar values need a definition. Bootgly has no container, and its
`Web\API\Action` builds controllers with no arguments, so the project ships its own `Action`.

Requests interleave inside a worker, so the container and the open transaction belong to one request and are
never shared. An adapter used outside `transact()` throws. Unit tests build use cases with in-memory fakes,
with no container.

The binding rules are in the [constitution](constitution.md) (principle IV) and the
`dear-you-architecture` skill (`.claude/skills/`).

See [Asynchronous HTTP and PostgreSQL](bootgly-async.md) for how workers handle concurrent requests,
when transactions reserve connections and how to integrate outbound HTTP calls.

## Front end — BFF

Pages: `/cadastro` (sign up), `/entrar` (sign in) and the protected `/diario` (diary).

- Server Actions call the API and store the tokens in `httpOnly` cookies (`dy_access`, `dy_refresh`).
- `src/proxy.ts` guards protected routes and renews the session with the refresh token (rotation).
- The browser never talks to the API and never sees a token.
