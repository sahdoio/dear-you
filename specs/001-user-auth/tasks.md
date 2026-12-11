# Tasks: User authentication

**Input**: `specs/001-user-auth/` (spec, plan, research, data-model, contracts)
**Tests**: mandatory (Constitution IV) — native Bootgly suite + Bruno.

> Refactored to the layered layout in specs/004-layered-architecture. The paths below (`Auth/`, `Controllers/`,
> `Models/`, `Resources/`) reflect the original implementation; they now live under `apps/api/modules/Auth/`
> (`Domain/`, `App/UseCases/`, `App/Http/`, `Infra/`) and `apps/api/modules/Shared/App/Http/` — see
> [plan.md](./plan.md#source-code-repository-root).

## Phase 1: Setup

- [x] T001 Generate the project with the kit: `bootgly projects create DearYou --interfaces=WPI` → `apps/api/`
- [x] T002 [P] `docker-compose.yml` (db, api, api-test), `.env.example`, `infra/` (registry, init SQL, PHP ini)
- [x] T003 [P] Initialize Spec Kit (`specify init --integration claude`) and constitution v1.0.0

## Phase 2: Foundational

- [x] T004 Configs `apps/api/configs/{app,auth,database}/*.Config.php` (secrets only via env)
- [x] T005 Migrations `apps/api/database/migrations/20261211000000_create_users.php` and `…000100_create_trusts.php`
- [x] T006 `apps/api/DearYou.Project.php`: `Web\App` with SecureHeaders, RequestId, CORS, BodyParser, Problems; boot fails without `AUTH_JWT_SECRET`
- [x] T007 [P] `Controllers/Controller.php` (parse, validate → 422, fail → RFC 9457, JWT per worker)
- [x] T008 [P] `Models/User.php`, `Resources/Users.php`
- [x] T009 E2E suite: `tests/E2E/autoboot.php` (Modes::Test, port 8102, schema recreated in `dearyou_test`) + `fixtures/`

## Phase 3: User Story 1 — Create an account (P1) 🎯 MVP

- [x] T010 [US1] E2E 1.2–1.6 (registration, duplicate, validation, invalid JSON, credentials at rest)
- [x] T011 [US1] `Auth/Accounts.php::register` + `Auth/Sessions.php::open` + `Auth/Grant.php`
- [x] T012 [US1] `Controllers/Registrations.php::create` + route `POST /v1/auth/register` (RateLimit 20/10min)
- [x] T013 [P] [US1] Bruno `Auth/01–03`

## Phase 4: User Story 2 — Sign in and view profile (P1)

- [x] T014 [US2] E2E 2.1–2.8 (credentials, enumeration, profile, missing/tampered/foreign/expired token)
- [x] T015 [US2] `Accounts::authenticate`/`find`, `Controllers/Sessions.php::create`, `Controllers/Profiles.php::show`
- [x] T016 [US2] JWT guard (`Policies(issuers, subject)`) with problem+json fallback on `GET /v1/auth/me`
- [x] T017 [P] [US2] Bruno `Auth/04–07`

## Phase 5: User Story 3 — Keep the session and sign out (P2)

- [x] T018 [US3] E2E 3.1–3.6 and 4.1–4.4 (rotation, grace window, reuse ⇒ revocation, idempotent logout)
- [x] T019 [US3] `Sessions::renew/close`, `Controllers/Sessions.php::update/delete` (401 only after the revocation commits)
- [x] T020 [P] [US3] Bruno `Auth/08–14`

## Phase 6: Polish

- [x] T021 Unit: `Accounts::normalize`, `Grant::export` (redaction), `Controller::fail`
- [x] T022 `bootgly lint check` clean; `bootgly test` 29/29; Bruno 15/15
- [ ] T023 Automated rate limit test (429) with an isolated cache segment
- [ ] T024 E-mail verification and password recovery (feature 002)
- [x] T025 Front end: registration/login screens in `apps/web` consuming `contracts/openapi.yaml` (feature 003) → specs/003-web-auth

## Dependencies

Setup → Foundational → US1 → US2 → US3 → Polish. US2 depends on US1 only to have an account in the tests.
