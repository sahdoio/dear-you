# Implementation Plan: Web authentication screens

**Branch**: `003-web-auth` | **Date**: 2026-12-11 | **Spec**: [spec.md](./spec.md)

## Summary

BFF pattern on Next.js 16: Server Actions call the API (contract `specs/001-user-auth/contracts/openapi.yaml`)
and store the tokens in httpOnly cookies; `proxy.ts` guards `/diario`, renews the access token via refresh
(rotation) and redirects invalid sessions. Forms use `useActionState` (they work without JS).

## Technical Context

**Language/Version**: TypeScript 5, React 19.3, Next.js 16.5 (App Router, Turbopack)

**Primary Dependencies**: no runtime dependencies beyond Next/React; dev: Vitest (unit), Playwright (E2E)

**Storage**: httpOnly cookies (`dy_access`, `dy_refresh`)

**Testing**: Vitest for pure modules (validation, problem mapping, JWT exp, safe `next`);
Playwright against `next start` + the `docker compose` API

**Target Platform**: modern browsers; Next's Node server

**Constraints**: no token exposed to client-side JS; `API_URL` server-only

## Constitution Check

| Principle | Status | Evidence |
| --- | --- | --- |
| I. Spec-Driven | ✅ | this directory |
| II. Privacy | ✅ | httpOnly cookies, BFF, `document.cookie` test |
| III. Native Bootgly | n/a | `apps/web`-only feature |
| IV. Contract + tests | ✅ | consumes contract 001; Vitest + Playwright |
| V. Simplicity | ✅ | no auth/validation library; small pure modules |

## Project Structure

```text
apps/web/
├── src/proxy.ts                    # route guard + transparent refresh
├── src/lib/api.ts                  # typed client (server)
├── src/lib/session.ts              # cookies (server-only)
├── src/lib/auth/{validation,problems,token,redirect}.ts   # pure modules + Vitest tests
├── src/app/actions/auth.ts         # register/login/logout Server Actions
├── src/app/(auth)/{entrar,cadastro}/page.tsx + forms
├── src/app/diario/page.tsx         # protected area (M2 placeholder)
├── e2e/auth.spec.ts                # Playwright
└── playwright.config.ts, vitest.config.ts
```

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
| --- | --- | --- |
| Refresh in `proxy.ts` | Server Components cannot write cookies; rotation must store the new pair | Client-side refresh would expose the refresh token to JS |
