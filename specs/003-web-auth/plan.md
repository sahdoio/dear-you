# Implementation Plan: Telas de autenticação no web

**Branch**: `003-web-auth` | **Date**: 2026-12-11 | **Spec**: [spec.md](./spec.md)

## Summary

Padrão BFF no Next.js 16: Server Actions chamam a API (contrato `specs/001-user-auth/contracts/openapi.yaml`)
e gravam os tokens em cookies httpOnly; o `proxy.ts` protege `/diario`, renova o access token via refresh
(rotação) e redireciona sessões inválidas. Formulários com `useActionState` (funcionam sem JS).

## Technical Context

**Language/Version**: TypeScript 5, React 19.3, Next.js 16.5 (App Router, Turbopack)

**Primary Dependencies**: nenhuma de runtime além de Next/React; dev: Vitest (unidade), Playwright (E2E)

**Storage**: cookies httpOnly (`dy_access`, `dy_refresh`)

**Testing**: Vitest para módulos puros (validação, mapeamento de problemas, JWT exp, `next` seguro);
Playwright contra `next start` + API do `docker compose`

**Target Platform**: browsers modernos; servidor Node do Next

**Constraints**: nenhum token exposto ao JS do cliente; `API_URL` só no servidor

## Constitution Check

| Princípio | Status | Evidência |
| --- | --- | --- |
| I. Spec-Driven | ✅ | este diretório |
| II. Privacidade | ✅ | cookies httpOnly, BFF, teste de `document.cookie` |
| III. Bootgly nativo | n/a | feature só do `apps/web` |
| IV. Contrato + testes | ✅ | consome o contrato 001; Vitest + Playwright |
| V. Simplicidade | ✅ | sem lib de auth/validação; módulos puros pequenos |

## Project Structure

```text
apps/web/
├── src/proxy.ts                    # guarda de rotas + refresh transparente
├── src/lib/api.ts                  # cliente tipado (servidor)
├── src/lib/session.ts              # cookies (server-only)
├── src/lib/auth/{validation,problems,token,redirect}.ts   # puros + testes Vitest
├── src/app/actions/auth.ts         # Server Actions register/login/logout
├── src/app/(auth)/{entrar,cadastro}/page.tsx + forms
├── src/app/diario/page.tsx         # área protegida (placeholder do M2)
├── e2e/auth.spec.ts                # Playwright
└── playwright.config.ts, vitest.config.ts
```

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
| --- | --- | --- |
| Refresh no `proxy.ts` | Server Components não podem gravar cookies; a rotação precisa gravar o novo par | Refresh no cliente exporia o refresh token ao JS |
