# Implementation Plan: Autenticação de usuários

**Branch**: `001-user-auth` | **Date**: 2026-12-11 | **Spec**: [spec.md](./spec.md)

## Summary

API JSON de autenticação do Dear You: cadastro, login, perfil, renovação e logout. Access token JWT HS256
(15 min) + refresh token opaco rotativo (30 dias) persistido como digest no store nativo `Trust` do Bootgly,
que já implementa rotação atômica, janela de tolerância de 5 s e detecção de reuso (revoga tudo). Senhas e
verificação de credenciais delegadas ao store nativo `Users` (Argon2id, timing uniforme, rehash-on-verify).

## Technical Context

**Language/Version**: PHP 8.4 (imagem `bootgly/bootgly.kit:1.4.17`)

**Primary Dependencies**: Bootgly 1.4.17 (`HTTP_Server_CLI`, `ADI` SQL/ORM/migrations/validation,
`API\Security` Users/Password/JWT/Trust) + plataforma Web (`Web\App`, `Web\API` Action/Problem/Resource).
Zero dependências Composer.

**Storage**: PostgreSQL 17 (driver assíncrono nativo do Bootgly). Banco `dearyou` (dev) e `dearyou_test` (E2E).

**Testing**: suíte nativa `bootgly test` (Unit + E2E com servidor em `Modes::Test`) e coleção Bruno
(`bruno/dear-you`) executada com `@usebruno/cli`.

**Target Platform**: Linux container (servidores Bootgly exigem `pcntl`/`posix`); macOS via Docker.

**Project Type**: web-service (API) em monorepo com front-end Next.js.

**Performance Goals**: p95 < 200 ms nas rotas sem hashing; hashing Argon2id (m=64 MiB, t=4) domina
login/cadastro (~100 ms).

**Constraints**: nenhum segredo no código; tokens/senhas nunca em claro no banco ou logs.

**Scale/Scope**: M1 — 5 rotas, 2 tabelas.

## Constitution Check

| Princípio | Status | Evidência |
| --- | --- | --- |
| I. Spec-Driven | ✅ | `specs/001-user-auth/*` antes do merge |
| II. Privacidade e segurança | ✅ | Argon2id, digest de refresh, respostas uniformes, `AUTH_JWT_SECRET` via env (boot falha < 32 bytes), `#[SensitiveParameter]`/`Redactable` |
| III. Bootgly nativo | ✅ | Users/Trust/JWT/Validation/ORM/migrations/RateLimit/CORS nativos; nenhum pacote externo |
| IV. Contrato + duas camadas de teste | ✅ | `contracts/openapi.yaml`, 29 casos `bootgly test`, 15 requests Bruno |
| V. Simplicidade e camadas | ✅ | rotas → controllers → `DearYou\Auth` (sem Request/Response) → stores nativos |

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

```text
apps/api/                      # Bootgly project "DearYou" (montado em /bootgly/projects/DearYou)
├── DearYou.Project.php        # Web\App + stack JSON (SecureHeaders, RequestId, CORS, BodyParser, Problems)
├── configs/{app,auth,database}/<scope>.Config.php
├── database/migrations/       # users, trusts
├── Auth/                      # domínio: Accounts, Sessions, Account, Grant
├── Controllers/               # Registrations, Sessions, Profiles (+ Controller base)
├── Models/User.php            # ORM
├── Resources/Users.php        # shape público (Web\API\Resource)
├── router/routes/API.routes.php
└── tests/{Unit,E2E}/
bruno/dear-you/                # coleção Bruno (Health + Auth)
infra/                         # registry Bootgly, init do Postgres, ini do PHP
docker-compose.yml             # db, api, api-test
apps/web/                      # Next.js (feature futura consome contracts/)
```

**Structure Decision**: monorepo com `apps/api` como projeto Bootgly autocontido montado no kit oficial via
Docker (o kit é veículo de entrega e não é versionado — Constituição III), `apps/web` para o front-end.

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
| --- | --- | --- |
| Transação por request em todas as rotas de auth | O `Trust`/`Users` precisam de leitura consistente (lock) e a revogação por reuso precisa commitar antes do 401 | Facade sem transação bloquearia o worker no `await` dentro do Fiber e perderia a semântica de lock |
