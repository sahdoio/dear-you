---
name: dear-you-architecture
description: "Modular Clean Architecture (Modules/<Module>/Domain|App|Infra, use cases, ports and adapters) and English-only rule for Dear You. Use before adding, moving or reviewing any code in apps/api, and when writing any doc, spec or commit in this repo."
user-invocable: true
---

# Dear You architecture

Binding source: `.specify/memory/constitution.md` (principles II and IV). This skill is the how-to.

## Language

Everything is English: identifiers, comments, error/log messages, docs, specs, plans, tasks, commits, PRs.
Only end-user-facing product copy follows the product locale.

## Modules and layers (apps/api)

Code lives in `Modules/<Module>/` (e.g. `Auth`, `Diary`), each with the same three layers. `Modules/Shared/`
holds what every module uses (same layers). Modules are not strict bounded contexts: limited coupling is OK.

| Layer | Path (inside `Modules/<Module>/`) | Contains | May depend on |
| --- | --- | --- | --- |
| Domain | `Domain/` | Entities and value objects (anemic), failure enums, small domain helpers | nothing outside Domain; side-effect-free PHP / Bootgly ABI utilities |
| Domain ports | `Domain/Ports/` | Interfaces for repositories, token stores, gateways, AI agents… | Domain |
| Use cases | `App/UseCases/` | Business rules — one class per use case, one public `execute()` | Domain (+ ports) |
| Delivery | `App/Http/` | Controllers, Resources (presenters) | Use cases, Domain, the module's `Infra\Container`, `Shared` |
| Infra | `Infra/` | Adapters implementing ports (SQL repositories, security, external APIs), ORM models, `Container` | everything inward + Bootgly |

Rules:

1. **Only use cases access persistence and other resources**, always through a port. Never `$Database`,
   ORM models, `Trust`, HTTP clients or SDKs inside a controller or domain class.
2. **Dependency inversion**: declare the interface in `Domain/Ports/`, implement it in `Infra/`, wire it in the
   module's `Infra/Container.php`. Use cases receive ports through the constructor.
3. **Use case contract**: constructor = ports; `execute(...)` = primitive or domain inputs; returns a domain
   value or a `Failure` enum case (no exceptions for expected business outcomes — results must survive the
   transaction boundary, e.g. a revocation that must commit before the client sees a 401).
4. **Controllers are thin**: parse → validate (422) → `new Container($Response->Database)->run(UseCase::class, fn)`
   → map result/failure to HTTP. The container owns the unit of work (transaction).
5. **Cross-module**: use the other module's Domain types, ports or use cases; never import its `Infra`.
   Anything every module needs goes to `Modules/Shared/`.
6. **Anemic domain, pragmatic coupling**: no rich aggregates by default; Bootgly is welcome in `Infra/` and
   `App/Http/`, avoided in `Domain/` and `App/UseCases/` when it means I/O.
7. Follow the Bootgly kit style (lint): one `use` per line, base-verb method names, semantic comments.

## Adding a feature — checklist

1. Spec in `specs/<###-name>/` (English).
2. Pick the module (or create `Modules/<Module>/` with `Domain/`, `App/`, `Infra/`).
3. Domain types and failures in `Domain/`; ports in `Domain/Ports/`.
4. Use case in `App/UseCases/<VerbNoun>.php` + unit test with in-memory fakes (`tests/Unit/`).
5. Adapter(s) in `Infra/…`, wired in the module's `Infra/Container.php`.
6. Controller action in `App/Http/Controllers/`, route in `router/routes/`, E2E case + Bruno request.
7. `lint check`, `api-test` and Bruno green.
