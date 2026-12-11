# Tasks: Autenticação de usuários

**Input**: `specs/001-user-auth/` (spec, plan, research, data-model, contracts)
**Tests**: obrigatórios (Constituição IV) — suíte nativa Bootgly + Bruno.

## Phase 1: Setup

- [x] T001 Gerar o projeto com o kit: `bootgly projects create DearYou --interfaces=WPI` → `apps/api/`
- [x] T002 [P] `docker-compose.yml` (db, api, api-test), `.env.example`, `infra/` (registry, init SQL, ini PHP)
- [x] T003 [P] Inicializar Spec Kit (`specify init --integration claude`) e constituição v1.0.0

## Phase 2: Foundational

- [x] T004 Configs `apps/api/configs/{app,auth,database}/*.Config.php` (segredos só via env)
- [x] T005 Migrations `apps/api/database/migrations/20261211000000_create_users.php` e `…000100_create_trusts.php`
- [x] T006 `apps/api/DearYou.Project.php`: `Web\App` com SecureHeaders, RequestId, CORS, BodyParser, Problems; falha no boot sem `AUTH_JWT_SECRET`
- [x] T007 [P] `Controllers/Controller.php` (parse, validate → 422, fail → RFC 9457, JWT por worker)
- [x] T008 [P] `Models/User.php`, `Resources/Users.php`
- [x] T009 Suíte E2E: `tests/E2E/autoboot.php` (Modes::Test, porta 8102, schema recriado em `dearyou_test`) + `fixtures/`

## Phase 3: User Story 1 — Criar conta (P1) 🎯 MVP

- [x] T010 [US1] E2E 1.2–1.6 (cadastro, duplicado, validação, JSON inválido, credenciais em repouso)
- [x] T011 [US1] `Auth/Accounts.php::register` + `Auth/Sessions.php::open` + `Auth/Grant.php`
- [x] T012 [US1] `Controllers/Registrations.php::create` + rota `POST /v1/auth/register` (RateLimit 20/10min)
- [x] T013 [P] [US1] Bruno `Auth/01–03`

## Phase 4: User Story 2 — Entrar e ver perfil (P1)

- [x] T014 [US2] E2E 2.1–2.8 (credenciais, enumeração, perfil, token ausente/adulterado/alheio/expirado)
- [x] T015 [US2] `Accounts::authenticate`/`find`, `Controllers/Sessions.php::create`, `Controllers/Profiles.php::show`
- [x] T016 [US2] Guard JWT (`Policies(issuers, subject)`) com fallback problem+json em `GET /v1/auth/me`
- [x] T017 [P] [US2] Bruno `Auth/04–07`

## Phase 5: User Story 3 — Manter sessão e sair (P2)

- [x] T018 [US3] E2E 3.1–3.6 e 4.1–4.4 (rotação, tolerância, reuso ⇒ revogação, logout idempotente)
- [x] T019 [US3] `Sessions::renew/close`, `Controllers/Sessions.php::update/delete` (401 só após commit da revogação)
- [x] T020 [P] [US3] Bruno `Auth/08–14`

## Phase 6: Polish

- [x] T021 Unit: `Accounts::normalize`, `Grant::export` (redação), `Controller::fail`
- [x] T022 `bootgly lint check` limpo; `bootgly test` 29/29; Bruno 15/15
- [ ] T023 Teste automatizado do rate limit (429) com segmento de cache isolado
- [ ] T024 Verificação de e-mail e recuperação de senha (feature 002)
- [x] T025 Front-end: telas de cadastro/login no `apps/web` consumindo `contracts/openapi.yaml` (feature 003) → specs/003-web-auth

## Dependencies

Setup → Foundational → US1 → US2 → US3 → Polish. US2 depende de US1 só para ter uma conta nos testes.
