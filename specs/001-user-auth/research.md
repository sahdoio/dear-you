# Research: Autenticação de usuários

## R1 — Onde rodar o Bootgly no macOS
- **Decisão**: imagem oficial `bootgly/bootgly.kit:1.4.17` via Docker Compose, montando `apps/api` em
  `/bootgly/projects/DearYou` e um registry próprio (`infra/bootgly/Bootgly.projects.php`, read-only).
- **Racional**: servidores Bootgly exigem Linux (`pcntl`/`posix`); o kit traz framework + plataforma Web
  pinados numa tag. O projeto foi gerado com `bootgly projects create DearYou --interfaces=WPI`.
- **Alternativas**: instalar o kit no host (`curl bootgly.com/install`) — servidor não roda no macOS.

## R2 — Modelo de sessão
- **Decisão**: JWT HS256 curto (15 min) + refresh token opaco rotativo no store `Bootgly\API\Security\Tokens\Trust`.
- **Racional**: front-end Next.js e futuro WhatsApp/mobile precisam de bearer tokens; `Trust` entrega
  rotação atômica (compare-and-set do digest), janela de 5 s para retries benignos e detecção de roubo com
  revogação total — tudo nativo.
- **Alternativas**: sessão por cookie (`Session` guard) — acopla a API ao browser; JWT longo sem refresh —
  sem revogação.

## R3 — Credenciais
- **Decisão**: `Bootgly\API\Security\Users` + `Password` (Argon2id m=64MiB t=4).
- **Racional**: timing uniforme com hash-isca para e-mails desconhecidos, rehash-on-verify, detecção de
  duplicidade pelo índice único (sem race read-then-write), savepoint dentro de transação.
- **Nota**: o store não conhece `name`; `Accounts::register` grava o nome na mesma transação.

## R4 — Formato de erro
- **Decisão**: RFC 9457 via `Web\API\Problem` + middleware `Web\API\Problems`, com extensão `code` estável e
  `errors` por campo em 422.

## R5 — Banco de testes
- **Decisão**: E2E contra PostgreSQL real em `dearyou_test` (criado pelo init do container), schema recriado
  (`DROP SCHEMA public CASCADE`) + migrations a cada execução; o autoboot recusa qualquer outro `DB_NAME`.
- **Alternativas**: SQLite temporário (como o Demo/Auth) — divergiria do dialeto de produção.

## R6 — Achados do Bootgly durante o spike
- JIT no AArch64 limita `opcache.jit_buffer_size` a 128M: a imagem avisa a cada comando → override em
  `infra/php/zzz-dearyou.ini`.
- `Minimum()` trata strings numéricas como números → limites de tamanho via `Regex('/\A.{m,n}\z/su')`
  (mesma solução do Demo/Auth).
