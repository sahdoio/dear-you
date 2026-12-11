# Implementation Plan: User authentication

**Branch**: `001-user-auth` | **Date**: 2026-12-11 | **Spec**: [spec.md](./spec.md)

## Summary

Dear You authentication JSON API: registration, login, profile, refresh and logout. JWT HS256 access token
(15 min) + opaque rotating refresh token (30 days) persisted as a digest in Bootgly's native `Trust` store,
which already implements atomic rotation, a 5 s grace window and reuse detection (revokes everything). Passwords
and credential verification are delegated to the native `Users` store (Argon2id, uniform timing, rehash-on-verify).

## Technical Context

**Language/Version**: PHP 8.4 (image `bootgly/bootgly.kit:1.4.17`)

**Primary Dependencies**: Bootgly 1.4.17 (`HTTP_Server_CLI`, `ADI` SQL/ORM/migrations/validation,
`API\Security` Users/Password/JWT/Trust) + Web platform (`Web\App`, `Web\API` Action/Problem/Resource).
Zero Composer dependencies.

**Storage**: PostgreSQL 17 (Bootgly's native async driver). Databases `dearyou` (dev) and `dearyou_test` (E2E).

**Testing**: native `bootgly test` suite (Unit + E2E with the server in `Modes::Test`) and the Bruno collection
(`bruno/dear-you`) run with `@usebruno/cli`.

**Target Platform**: Linux container (Bootgly servers require `pcntl`/`posix`); macOS via Docker.

**Project Type**: web-service (API) in a monorepo with a Next.js front end.

**Performance Goals**: p95 < 200 ms on routes without hashing; Argon2id hashing (m=64 MiB, t=4) dominates
login/registration (~100 ms).

**Constraints**: no secrets in code; tokens/passwords never in clear text in the database or logs.

**Scale/Scope**: M1 — 5 routes, 2 tables.

## Constitution Check

| Principle | Status | Evidence |
| --- | --- | --- |
| I. Spec-Driven | ✅ | `specs/001-user-auth/*` before merge |
| II. Privacy and security | ✅ | Argon2id, refresh digest, uniform responses, `AUTH_JWT_SECRET` via env (boot fails < 32 bytes), `#[SensitiveParameter]`/`Redactable` |
| III. Native Bootgly | ✅ | Native Users/Trust/JWT/Validation/ORM/migrations/RateLimit/CORS; no external packages |
| IV. Contract + two test layers | ✅ | `contracts/openapi.yaml`, 29 `bootgly test` cases, 15 Bruno requests |
| V. Simplicity and layers | ✅ | routes → controllers → `DearYou\Auth` (no Request/Response) → native stores |

## Project Structure

### Documentation (this feature)

```text
specs/001-user-auth/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/openapi.yaml
├── checklists/requirements.md
└── tasks.md
```

### Source Code (repository root)

Refactored to the layered layout in specs/004-layered-architecture.

```text
backend/                      # Bootgly project "DearYou" (mounted at /bootgly/projects/DearYou)
├── DearYou.Project.php        # Web\App + JSON stack (SecureHeaders, RequestId, CORS, BodyParser, Problems)
├── modules/
│   ├── Shared/                    # cross-module kernel
│   │   └── App/Http/              # Controller base (input parsing, validation, RFC 9457 problems)
│   └── Auth/
│       ├── Domain/                # Account, Grant, Session, Rotation, Failure (enum)
│       │   └── Ports/             # Accounts, Tokens (interfaces)
│       ├── App/
│       │   ├── UseCases/          # RegisterAccount, AuthenticateAccount, RefreshSession, EndSession, ShowProfile
│       │   └── Http/              # Controllers (Registrations, Sessions, Profiles), Resources/Users
│       └── Infra/                 # Container (composition root), Persistence/ (Accounts adapter, Models/User), Security/ (Tokens adapter, Keys)
├── configs/{app,auth,database}/<scope>.Config.php
├── database/migrations/       # users, trusts
├── router/routes/API.routes.php
└── tests/{Unit,E2E}/
bruno/dear-you/                # Bruno collection (Health + Auth)
docker/                        # compose file, Bootgly registry, Postgres init, PHP ini
                               # (docker/docker-compose.yml: db, api, api-test)
frontend/                      # Next.js (a later feature consumes contracts/)
```

**Structure Decision**: monorepo with `backend` as a self-contained Bootgly project mounted into the official
kit via Docker (the kit is a delivery vehicle and is not versioned — Constitution III), and `frontend` for the
front end.

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
| --- | --- | --- |
| Per-request transaction on all auth routes | `Trust`/`Users` need consistent reads (locking) and reuse revocation must commit before the 401 | A facade without a transaction would block the worker on the `await` inside the Fiber and lose the locking semantics |
