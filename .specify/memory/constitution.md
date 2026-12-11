# Dear You Constitution

Dear You é um diário agêntico: um agente de IA que conversa com a pessoa, organiza as entradas e devolve
insights sobre ela mesma. Esta constituição governa todas as features do monorepo (`apps/api`, `apps/web`).

## Core Principles

### I. Spec-Driven (NON-NEGOTIABLE)

Toda feature nasce em `specs/<###-nome>/` pelo fluxo do Spec Kit: `spec.md` → `plan.md` (+ `research.md`,
`data-model.md`, `contracts/`, `quickstart.md`) → `tasks.md` → implementação. Código sem spec não entra em
`main`. Mudança de comportamento atualiza a spec no mesmo PR.

### II. Privacidade e segurança por padrão

Diários são dados íntimos. Senhas usam Argon2id (`Bootgly\API\Security\Password`); tokens opacos são
guardados só como digest; segredos vêm de variáveis de ambiente (`Config->bind`), nunca do código; falhas de
autenticação respondem de forma uniforme (sem enumerar contas); logs nunca carregam senha, token ou
conteúdo de diário. Na dúvida, coletar menos.

### III. Bootgly nativo na API

A API usa o framework Bootgly pelo caminho canônico: kit `bootgly/bootgly.kit`, `HTTP_Server_CLI` via
`Web\App`, ORM/migrations/validação/segurança nativos e a suíte de testes nativa (`bootgly test`). Pacote de
terceiros que concorra com um componente nativo exige justificativa no `plan.md`. Regras do kit
(`projects/.agents/rules/`) valem para `apps/api`.

### IV. Contrato primeiro, testado em duas camadas

Cada endpoint tem contrato em `specs/<feature>/contracts/` (OpenAPI). Toda rota tem: (a) caso E2E na suíte
nativa do Bootgly e (b) request na coleção Bruno (`bruno/`) com asserts. Erros seguem RFC 9457
(`application/problem+json`). Os testes rodam verdes antes do merge.

### V. Simplicidade e camadas

Rotas → controllers → serviços de domínio → stores/modelos. Domínio não recebe `Request`/`Response`. Sem
abstração especulativa (YAGNI); a complexidade extra é registrada em *Complexity Tracking* do plano.

## Stack e restrições

- Monorepo: `apps/api` (Bootgly 1.4.x, PHP 8.4), `apps/web` (Next.js + React + TypeScript), `specs/`,
  `bruno/`, `docker-compose.yml` na raiz.
- Banco: PostgreSQL 17. Execução local sempre via Docker Compose (servidores Bootgly exigem Linux).
- API versionada por prefixo de rota (`/v1/...`). JSON em `snake_case`.
- IA (a partir do M2): Claude via camada própria de agente, isolada atrás de uma interface do domínio.

## Fluxo de desenvolvimento

- Branch por feature com o nome da spec (`001-user-auth`); Conventional Commits.
- Definition of done da API: `bootgly lint check` limpo, `bootgly test` verde, coleção Bruno verde contra a
  stack do compose, spec/tarefas atualizadas.
- Front-end consome apenas contratos publicados em `specs/*/contracts/`.

## Governance

Esta constituição prevalece sobre outras práticas do repositório. Emendas exigem PR que altere este arquivo,
explique o motivo e incremente a versão (SemVer: MAJOR remove/redefine princípio, MINOR adiciona, PATCH
esclarece). Toda revisão de PR verifica conformidade com os princípios I–V.

**Version**: 1.0.0 | **Ratified**: 2026-12-11 | **Last Amended**: 2026-12-11
