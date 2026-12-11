# Tasks: Web authentication screens

**Input**: `specs/003-web-auth/` + contract `specs/001-user-auth/contracts/openapi.yaml`
**Tests**: mandatory — Vitest (pure modules) + Playwright (flows against the real stack).

## Phase 1: Setup

- [x] T001 Dev deps `vitest` and `@playwright/test`; `vitest.config.ts`, `playwright.config.ts`, `test` and `test:e2e` scripts
- [x] T002 `API_URL` (server) in `.env.example`

## Phase 2: Foundational

- [x] T003 [P] `src/lib/auth/validation.ts` (+ test) — contract 001 rules with pt-BR messages
- [x] T004 [P] `src/lib/auth/problems.ts` (+ test) — RFC 9457 `code` → pt-BR messages
- [x] T005 [P] `src/lib/auth/token.ts` (+ test) — reads the JWT `exp`, expiration with a 30 s margin
- [x] T006 [P] `src/lib/auth/redirect.ts` (+ test) — `next` only for internal paths
- [x] T007 Server-only `src/lib/api.ts`, tolerant of 429/HTML; `src/lib/session.ts` (httpOnly cookies)

## Phase 3: US1 — Create an account (P1)

- [x] T008 [US1] `register` Server Action in `src/app/actions/auth.ts`
- [x] T009 [US1] `/cadastro` with `useActionState`, per-field errors, preserved fields
- [x] T010 [US1] E2E: registration → /diario; duplicate e-mail; validation

## Phase 4: US2 — Sign in and signed-in area (P1)

- [x] T011 [US2] `login` Server Action (+ safe `next`) and `/entrar`
- [x] T012 [US2] `src/proxy.ts`: guards `/diario`, redirects signed-in users away from `/entrar`/`/cadastro`
- [x] T013 [US2] `/diario` showing the profile (`GET /v1/auth/me`)
- [x] T014 [US2] E2E: wrong credentials, redirect with `next`, login, httpOnly cookies

## Phase 5: US3 — Continuous session and sign out (P2)

- [x] T015 [US3] Transparent refresh in `proxy.ts` (rotation; failure ⇒ clears cookies → /entrar)
- [x] T016 [US3] `logout` Server Action (revokes in the API, always clears cookies)
- [x] T017 [US3] E2E: expired access token renews; logout ends the session

## Phase 6: Polish

- [x] T018 `npm run lint`, `npm run build`, `npm test`, `npm run test:e2e` green
- [x] T019 Monorepo README with the web commands
