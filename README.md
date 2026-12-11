# Dear You

> Um diário agêntico que conversa com você.

Monorepo do Dear You — API em [Bootgly](https://github.com/bootgly/bootgly) (PHP 8.4, servidor HTTP assíncrono
nativo) e front-end em Next.js, desenvolvido com [GitHub Spec Kit](https://github.com/github/spec-kit).

| Pasta | O que é |
| --- | --- |
| `apps/api` | Projeto Bootgly `DearYou` (JSON API) |
| `apps/web` | Next.js (React + TypeScript + Tailwind) |
| `specs/` | Specs do Spec Kit — `001-user-auth` é o módulo atual |
| `.specify/` | Constituição, templates e scripts do Spec Kit |
| `bruno/dear-you` | Coleção [Bruno](https://www.usebruno.com/) da API |
| `infra/` | Registry do Bootgly, init do Postgres, ajustes de PHP |

## Rodando

Requisitos: Docker, Node 20+. (Servidores Bootgly precisam de Linux — no macOS a API roda sempre no Docker.)

```bash
cp .env.example .env
sed -i '' "s/^AUTH_JWT_SECRET=$/AUTH_JWT_SECRET=$(openssl rand -hex 32)/" .env   # Linux: sed -i
docker compose up -d                 # Postgres + API em http://localhost:8787
cd apps/web && npm install && npm run dev   # front em http://localhost:3000
```

## Testes

```bash
docker compose run --rm api-test                          # suíte nativa Bootgly (Unit + E2E)
cd bruno/dear-you && npx @usebruno/cli run --env local    # coleção Bruno contra a API local
docker compose run --rm --entrypoint bootgly api lint check
cd apps/web && npm test                                   # Vitest (validação, problemas, tokens)
cd apps/web && npm run test:e2e                           # Playwright contra a stack real (API no ar)
```

## Web — telas de auth (`specs/003-web-auth`)

`/cadastro`, `/entrar` e a área protegida `/diario`. Padrão BFF: Server Actions falam com a API e guardam os
tokens em cookies httpOnly (`dy_access`, `dy_refresh`); o `src/proxy.ts` protege rotas e renova a sessão via
refresh token. O browser nunca fala com a API nem vê tokens.

## API v1 — Autenticação

| Método | Rota | |
| --- | --- | --- |
| POST | `/v1/auth/register` | cria conta + tokens |
| POST | `/v1/auth/login` | access (JWT 15 min) + refresh (rotativo, 30 dias) |
| POST | `/v1/auth/refresh` | rotação; reuso ⇒ revoga todas as sessões |
| POST | `/v1/auth/logout` | encerra a sessão do dispositivo |
| GET | `/v1/auth/me` | perfil (Bearer) |
| GET | `/health` | healthcheck |

Contrato completo: [`specs/001-user-auth/contracts/openapi.yaml`](specs/001-user-auth/contracts/openapi.yaml).
Erros seguem RFC 9457 (`application/problem+json`) com `code` estável.

## Fluxo de desenvolvimento (Spec Kit)

`/speckit-specify` → `/speckit-plan` → `/speckit-tasks` → `/speckit-implement`. Princípios em
[`.specify/memory/constitution.md`](.specify/memory/constitution.md).
