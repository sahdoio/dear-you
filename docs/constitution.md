# Dear You Constitution

Dear You is an agentic diary: an AI agent that talks with a person, organizes their entries and gives back
insights about themselves. This constitution governs every feature of the monorepo (`backend`, `frontend`).

## Core Principles

### I. Spec-Driven on GitHub Projects (NON-NEGOTIABLE)

Every feature starts as a `spec` issue in the **Dear You** GitHub Project (<https://github.com/users/sahdoio/projects/9>),
created from the *Feature spec* issue template: specification (stories, requirements, success criteria) →
implementation plan → tasks, all in the issue. The implementing PR closes the issue. Code without a spec does
not reach `main`. A behavior change updates its spec issue (and `docs/openapi.yaml`) in the same cycle.

### II. English Only (NON-NEGOTIABLE)

Everything written in this repository is in English: code (identifiers, comments, log and error messages),
documentation, spec issues, plans, tasks, README files, agent instructions, commit messages and PR descriptions.
The only exception is end-user-facing product copy, which follows the product's locale.

### III. Privacy and Security by Default

Diaries are intimate data. Passwords use Argon2id (`Bootgly\API\Security\Password`); opaque tokens are stored
only as digests; secrets come from environment variables (`Config->bind`), never from code; authentication
failures answer uniformly (no account enumeration); logs never carry passwords, tokens or diary content.
When in doubt, collect less.

### IV. Modular Clean Architecture with Use Cases (NON-NEGOTIABLE)

The API follows a pragmatic Clean Architecture / ports-and-adapters layout, **organized in modules**
(`backend/modules/<Module>/`, namespace `DearYou\Modules\<Module>` via Composer PSR-4), each with three layers — **Domain**, **App** and **Infra**. Modules are not
strict DDD bounded contexts: some coupling between them is accepted, but it stays explicit and small.

- **Use cases (action pattern) own the business rules.** One class per use case under
  `modules/<Module>/App/UseCases/`, with a single public `execute()` method. The domain is intentionally
  anemic: entities and value objects carry data; small domain classes are allowed when they earn their place.
- **Only use cases touch persistence and other resources**, and always through ports (interfaces) declared in
  `modules/<Module>/Domain/Ports/`. Implementations (adapters) live in `modules/<Module>/Infra/`. Inside a
  module, dependencies point inward: `Infra → App → Domain`; `Domain` depends on no other layer.
- **Delivery is thin.** Controllers (`modules/<Module>/App/Http/`) parse and validate input, run one use case
  and translate its result into HTTP. They never query a database or call an external service.
- **Cross-module access** goes through the other module's `Domain` types, ports or use cases — never its
  `Infra`. Code shared by every module lives in `modules/Shared/` (same three layers).
- **Framework coupling is accepted but contained.** Bootgly is used freely in `Infra/` and `App/Http/`;
  `Domain/` and `App/UseCases/` avoid Bootgly I/O (`ADI` databases, `WPI` HTTP) and may only use side-effect-free
  utilities. Decouple when it is cheap; do not build speculative abstractions.

### V. Bootgly Native in the API

The API uses Bootgly the canonical way: the `bootgly/bootgly.kit` image, `HTTP_Server_CLI` through `Web\App`,
native ORM/migrations/validation/security, and the native test suite (`bootgly test`). A third-party package
that competes with a native component needs a justification in the spec's implementation plan. The kit rules
(`projects/.agents/rules/`) apply to `backend`.

### VI. Contract First, Tested in Two Layers

Every endpoint is described in the OpenAPI contract `docs/openapi.yaml`. Every route has (a) an E2E case in the
native Bootgly suite and (b) a request in the Bruno collection (`bruno/`) with assertions. Use cases have unit
tests with in-memory port fakes. Errors follow RFC 9457 (`application/problem+json`). Tests are green before
merge.

### VII. Simplicity

YAGNI. Extra complexity is justified in the spec issue's implementation plan.

## Stack and Constraints

- Monorepo with isolated top-level folders: `backend/` (the Bootgly project only — Bootgly 1.5.x, PHP 8.5; the
  framework comes from the kit image), `frontend/` (Next.js + React + TypeScript), `docker/` (compose file and
  infrastructure), `docs/` (documentation, constitution, OpenAPI contract) and `bruno/`. Specs live in GitHub issues. The root `Makefile` is the entry point.
- Database: PostgreSQL 17. Local runs always go through Docker Compose (Bootgly servers require Linux).
- API versioned by route prefix (`/v1/...`). JSON in `snake_case`.
- AI (from M2): Claude through the project's own agent layer, behind a domain port.

## Development Workflow

- One branch per feature named after its spec (`005-short-name`); Conventional Commits, in English; the PR
  says `Closes #<spec issue>`.
- API definition of done: `bootgly lint check` clean, `bootgly test` green, Bruno collection green against the
  compose stack, spec issue tasks ticked.
- The front end only consumes what `docs/openapi.yaml` publishes.

## Governance

This constitution prevails over other repository practices. Amendments require a PR that changes this file,
explains why and bumps the version (SemVer: MAJOR removes/redefines a principle, MINOR adds one, PATCH
clarifies). Every PR review checks compliance with principles I–VII.

**Version**: 3.0.0 | **Ratified**: 2026-12-11 | **Last Amended**: 2026-12-11
