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
│   ├── Shared/                # cross-module kernel (controller base, Action, DI container, Work, config access)
│   └── Auth/
│       ├── Domain/            # entities/value objects (anemic), Failure enum, Ports/ (interfaces)
│       ├── App/UseCases/      # business rules — one class per use case, single execute()
│       ├── App/Http/          # controllers, resources, failure → RFC 9457 mapping
│       └── Infra/             # adapters (PostgreSQL, JWT + Trust), Definitions.php (port → adapter bindings)
├── configs/  database/{migrations,seeders}/  router/  tests/{Unit,E2E}/
```

- Only use cases touch persistence and other resources, always through ports implemented in `Infra/`.
- Controllers parse and validate input, run one use case through the unit of work, then translate the result
  into HTTP.
- Expected business outcomes are returned as `Failure` enum cases, so side effects (e.g. revoking every session
  on refresh token reuse) commit before the error response.

### Dependency injection

[PHP-DI](https://php-di.org/) (`backend/composer.json`) resolves every service. Bootgly has no container, and
its `Web\API\Action` builds controllers with no arguments, so the project ships its own `Action`.

| Piece | Role |
| --- | --- |
| `Shared/Infra/Container::root()` | One container per worker: controllers, presenters, `Work`. It refuses to build a `Transaction`. |
| `Shared/Infra/Container::scope($transaction)` | A short-lived container per transaction, where adapters are bound to that transaction. |
| `Shared/Infra/Work::run()` | Opens the transaction, resolves the use case from the scope, returns the result after commit. |
| `Shared/App/Http/Action` | Route handler: a fresh, autowired controller per request. |
| `<Module>/Infra/Definitions` | Port → adapter bindings and adapter factories (registered in `Container::MODULES`). |

```php
$result = $this->Work->run(
   $response->Database,
   ShowProfile::class,
   static fn (ShowProfile $useCase) => $useCase->execute($user)
);
```

Requests interleave inside a worker (`$response->defer`), so the open transaction never lives in shared state:
each run gets its own scope (about 7 µs per request). Use cases keep plain constructor injection, and unit
tests build them with in-memory fakes, with no container.

The binding rules are in the [constitution](constitution.md) (principle IV) and the
`dear-you-architecture` skill (`.claude/skills/`).

## Front end — BFF

Pages: `/cadastro` (sign up), `/entrar` (sign in) and the protected `/diario` (diary).

- Server Actions call the API and store the tokens in `httpOnly` cookies (`dy_access`, `dy_refresh`).
- `src/proxy.ts` guards protected routes and renews the session with the refresh token (rotation).
- The browser never talks to the API and never sees a token.
