# Tasks: Telas de autenticação no web

**Input**: `specs/003-web-auth/` + contrato `specs/001-user-auth/contracts/openapi.yaml`
**Tests**: obrigatórios — Vitest (módulos puros) + Playwright (fluxos contra a stack real).

## Phase 1: Setup

- [x] T001 Dev deps `vitest` e `@playwright/test`; `vitest.config.ts`, `playwright.config.ts`, scripts `test` e `test:e2e`
- [x] T002 `API_URL` (servidor) em `.env.example`

## Phase 2: Foundational

- [x] T003 [P] `src/lib/auth/validation.ts` (+ teste) — regras do contrato 001 em pt-BR
- [x] T004 [P] `src/lib/auth/problems.ts` (+ teste) — `code` RFC 9457 → mensagens pt-BR
- [x] T005 [P] `src/lib/auth/token.ts` (+ teste) — leitura de `exp` do JWT, expiração com folga de 30 s
- [x] T006 [P] `src/lib/auth/redirect.ts` (+ teste) — `next` só para caminhos internos
- [x] T007 `src/lib/api.ts` servidor-only, tolerante a 429/HTML; `src/lib/session.ts` (cookies httpOnly)

## Phase 3: US1 — Criar conta (P1)

- [x] T008 [US1] Server Action `register` em `src/app/actions/auth.ts`
- [x] T009 [US1] `/cadastro` com `useActionState`, erros por campo, campos preservados
- [x] T010 [US1] E2E: cadastro → /diario; e-mail duplicado; validação

## Phase 4: US2 — Entrar e área logada (P1)

- [x] T011 [US2] Server Action `login` (+ `next` seguro) e `/entrar`
- [x] T012 [US2] `src/proxy.ts`: guarda `/diario`, redireciona logados fora de `/entrar`/`/cadastro`
- [x] T013 [US2] `/diario` mostrando o perfil (`GET /v1/auth/me`)
- [x] T014 [US2] E2E: credenciais erradas, redirect com `next`, login, cookies httpOnly

## Phase 5: US3 — Sessão contínua e sair (P2)

- [x] T015 [US3] Refresh transparente no `proxy.ts` (rotação; falha ⇒ limpa cookies → /entrar)
- [x] T016 [US3] Server Action `logout` (revoga na API, sempre limpa cookies)
- [x] T017 [US3] E2E: access expirado renova; logout encerra

## Phase 6: Polish

- [x] T018 `npm run lint`, `npm run build`, `npm test`, `npm run test:e2e` verdes
- [x] T019 README do monorepo com os comandos do web
