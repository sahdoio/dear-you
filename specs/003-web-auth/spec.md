# Feature Specification: Web authentication screens

**Feature Branch**: `003-web-auth`

**Created**: 2026-12-11

**Status**: Approved

**Input**: User description: "Web auth screens — registration, login, signed-in area and logout in Next.js consuming the 001-user-auth API."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Create an account on the site (Priority: P1)

A new person opens Dear You, fills in name, e-mail and password and lands straight in their journal, already
signed in.

**Why this priority**: it is the product's front door on the web.

**Independent Test**: open `/cadastro`, submit valid data and verify that `/diario` shows the person's name.

**Acceptance Scenarios**:

1. **Given** a new e-mail, **When** the person submits a valid registration, **Then** they are redirected to
   `/diario`, which greets them by name.
2. **Given** an already registered e-mail, **When** they submit the registration, **Then** they stay on `/cadastro`
   with the message "Este e-mail já está cadastrado." ("This e-mail is already registered.") on the e-mail field,
   and the name/e-mail fields preserved (never the password).
3. **Given** invalid data (empty name, malformed e-mail, password < 8), **When** they submit, **Then** they see
   per-field errors in Portuguese (pt-BR), without calling the API.

---

### User Story 2 - Sign in and access the signed-in area (Priority: P1)

A person with an account signs in with e-mail and password and accesses `/diario`; anyone not signed in cannot.

**Independent Test**: without a session, `/diario` redirects to `/entrar`; after a valid login, `/diario` opens.

**Acceptance Scenarios**:

1. **Given** correct credentials, **When** they sign in, **Then** they go to `/diario` (or to the page they tried
   to open).
2. **Given** a wrong password or a non-existent e-mail, **When** they sign in, **Then** they see
   "E-mail ou senha inválidos." ("Invalid e-mail or password.") without indicating which field was wrong.
3. **Given** no session, **When** they open `/diario`, **Then** they are redirected to `/entrar?next=/diario`.
4. **Given** an active session, **When** they open `/entrar` or `/cadastro`, **Then** they are redirected to
   `/diario`.

---

### User Story 3 - Continuous session and sign out (Priority: P2)

The session renews itself while the refresh token is valid; the person can sign out at any time.

**Independent Test**: with the access token expired (cookie removed) and a valid refresh token, `/diario` keeps
opening and a new access token is stored; after signing out, `/diario` requires login again.

**Acceptance Scenarios**:

1. **Given** a missing/expired access token and a valid refresh token, **When** they open a protected page,
   **Then** the session is renewed transparently (refresh rotation).
2. **Given** an invalid, expired or reused refresh token, **When** they open a protected page, **Then** the
   cookies are cleared and the person goes to `/entrar`.
3. **Given** an active session, **When** they click "Sair" ("Sign out"), **Then** the session is ended in the API,
   the cookies are cleared and they go to `/entrar`.

### Edge Cases

- API down → message "Não foi possível falar com o servidor. Tente de novo." ("Could not reach the server. Try
  again.") (no error screen).
- API rate limit (429) → "Muitas tentativas. Aguarde um minuto e tente de novo." ("Too many attempts. Wait a
  minute and try again.")
- `next` only accepts internal paths (starting with `/` and not `//`) — prevents open redirect.
- JavaScript disabled → forms keep working (Server Actions with `<form action>`).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The web app MUST offer `/cadastro`, `/entrar` and the protected area `/diario`.
- **FR-002**: Tokens MUST live only in `httpOnly`, `SameSite=Lax` cookies, `Secure` in production — never in
  `localStorage` nor accessible to client-side JavaScript.
- **FR-003**: Every call to the auth API MUST happen on the Next server (Server Actions / proxy) — the browser
  never sees the refresh token.
- **FR-004**: The web app MUST validate fields with the same rules as contract 001 before calling the API.
- **FR-005**: The web app MUST translate the API's RFC 9457 `code` values into Portuguese (pt-BR) messages.
- **FR-006**: Protected routes MUST renew the session via refresh when the access token is missing or < 30 s
  from expiring.
- **FR-007**: Logout MUST revoke the session in the API and clear the cookies even if the API fails.

### Key Entities

- **Web session**: cookie pair `dy_access` (JWT, lifetime = `expires_in`) and `dy_refresh` (opaque, 30 days).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: All acceptance scenarios covered by green E2E tests (Playwright) against the real stack.
- **SC-002**: No token accessible via `document.cookie` (verified in a test).
- **SC-003**: From registration to the journal in a single submission.

## Assumptions

- The journal content (`/diario`) is a placeholder until the conversational journal feature (M2).
- E-mail verification and password recovery are left for feature 002.
