# Research: User authentication

## R1 — Where to run Bootgly on macOS
- **Decision**: official image `bootgly/bootgly.kit:1.4.17` via Docker Compose, mounting `backend` at
  `/bootgly/projects/DearYou` plus a dedicated registry (`docker/bootgly/Bootgly.projects.php`, read-only).
- **Rationale**: Bootgly servers require Linux (`pcntl`/`posix`); the kit ships the framework + Web platform
  pinned to a tag. The project was generated with `bootgly projects create DearYou --interfaces=WPI`.
- **Alternatives**: installing the kit on the host (`curl bootgly.com/install`) — the server does not run on macOS.

## R2 — Session model
- **Decision**: short JWT HS256 (15 min) + opaque rotating refresh token in the `Bootgly\API\Security\Tokens\Trust` store.
- **Rationale**: the Next.js front end and future WhatsApp/mobile clients need bearer tokens; `Trust` provides
  atomic rotation (compare-and-set on the digest), a 5 s window for benign retries and theft detection with
  full revocation — all native.
- **Alternatives**: cookie session (`Session` guard) — couples the API to the browser; long-lived JWT without
  refresh — no revocation.

## R3 — Credentials
- **Decision**: `Bootgly\API\Security\Users` + `Password` (Argon2id m=64MiB t=4).
- **Rationale**: uniform timing with a decoy hash for unknown e-mails, rehash-on-verify, duplicate detection via
  the unique index (no read-then-write race), savepoint inside the transaction.
- **Note**: the store does not know about `name`; `Accounts::register` writes the name in the same transaction.

## R4 — Error format
- **Decision**: RFC 9457 via `Web\API\Problem` + the `Web\API\Problems` middleware, with a stable `code`
  extension and per-field `errors` on 422.

## R5 — Test database
- **Decision**: E2E against real PostgreSQL in `dearyou_test` (created by the container init), schema recreated
  (`DROP SCHEMA public CASCADE`) + migrations on every run; the autoboot refuses any other `DB_NAME`.
- **Alternatives**: temporary SQLite (like Demo/Auth) — would diverge from the production dialect.

## R6 — Bootgly findings during the spike
- JIT on AArch64 caps `opcache.jit_buffer_size` at 128M: the image warns on every command → override in
  `docker/php/zzz-dearyou.ini`.
- `Minimum()` treats numeric strings as numbers → length limits via `Regex('/\A.{m,n}\z/su')`
  (same workaround as Demo/Auth).
