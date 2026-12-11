# Feature Specification: User authentication

**Feature Branch**: `001-user-auth`

**Created**: 2026-12-11

**Status**: Approved

**Input**: User description: "User authentication (registration, login, refresh, logout, profile) — first Dear You module, tested via Bruno and the native suite."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Create an account (Priority: P1)

A new person enters a name, e-mail and password and gets a Dear You account, already authenticated to start
writing.

**Why this priority**: without an account there is no personal journal; it is the product's front door.

**Independent Test**: submit a valid registration and verify that the account was created and access
credentials were returned.

**Acceptance Scenarios**:

1. **Given** an e-mail not yet registered, **When** the person submits a valid name, e-mail and password, **Then**
   the account is created (201), the profile is returned without the password and a token pair (access + refresh)
   is issued.
2. **Given** an already registered e-mail (in any case, e.g. `Ana@x.com` vs `ana@x.com`), **When** someone tries
   to register it again, **Then** they get 409 and no new account is created.
3. **Given** invalid data (malformed e-mail, password shorter than 8 characters, empty name), **When** the
   registration is submitted, **Then** they get 422 with per-field errors.

---

### User Story 2 - Sign in and view own profile (Priority: P1)

A person with an account signs in with e-mail and password and accesses protected routes, starting with their
own profile.

**Why this priority**: without login there is no way back to the journal; it is part of the MVP along with
registration.

**Independent Test**: with an existing account, log in and call the profile endpoint with the access token.

**Acceptance Scenarios**:

1. **Given** an existing account, **When** the person submits correct credentials, **Then** they get 200 with
   profile and tokens.
2. **Given** a wrong password **or** a non-existent e-mail, **When** they try to sign in, **Then** they get the
   same 401 response (`invalid_credentials`), without revealing which part failed.
3. **Given** a valid access token, **When** they request the profile, **Then** they get 200 with id, name, e-mail
   and creation date.
4. **Given** a missing, malformed, tampered or expired token, **When** they request the profile, **Then** they
   get 401.

---

### User Story 3 - Keep the session and sign out (Priority: P2)

The app keeps the person signed in by renewing access without asking for the password again, and lets them sign
out of the device.

**Why this priority**: access tokens are short-lived for security; without renewal the experience breaks every
15 minutes.

**Independent Test**: use the refresh token to obtain a new pair; reusing the old one must fail; signing out
invalidates the refresh token.

**Acceptance Scenarios**:

1. **Given** a valid refresh token, **When** the app requests a refresh, **Then** it gets a new pair and the
   previous refresh token stops working (rotation).
2. **Given** an already rotated refresh token being replayed (a sign of theft), **When** it is used, **Then** the
   refresh fails with 401 and **all** of the account's sessions are revoked.
3. **Given** an active session, **When** the person signs out (logout) with their refresh token, **Then** they get
   204 and that token no longer refreshes. Logout is idempotent.

### Edge Cases

- E-mail with leading/trailing spaces or uppercase letters → normalized (trim + lowercase) before storing/comparing.
- Non-JSON body or invalid JSON → 422 (required fields missing), never 500.
- Very long password (> 1024 characters) → 422 (prevents hashing abuse).
- Name longer than 120 characters → 422.
- Malformed or unknown refresh token → 401 `invalid_refresh_token`.
- Replaying the **immediately previous** token within 5 s of the rotation (network retry / concurrent tabs) →
  401 `invalid_refresh_token` **without** revoking (the `Trust` grace window); outside it, or an older token,
  counts as reuse.
- Access token signed with another key or with a different `alg` → 401.
- Non-existent route → 404 as `application/problem+json`.
- Database unavailable → 503/500 as problem+json, without leaking internal details in production.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST allow registration with a name (1–120), a valid e-mail (≤ 254) and a password (8–1024).
- **FR-002**: The system MUST enforce case-insensitive e-mail uniqueness.
- **FR-003**: The system MUST store passwords only as Argon2id hashes.
- **FR-004**: The system MUST authenticate by e-mail + password with a uniform response and timing for a
  non-existent account and a wrong password.
- **FR-005**: The system MUST issue a JWT access token (HS256) valid for 15 minutes containing `sub`
  (account id), `email`, `iat`, `exp`, `iss`.
- **FR-006**: The system MUST issue an opaque refresh token (selector + validator) valid for 30 days,
  persisted only as a digest.
- **FR-007**: The system MUST rotate the refresh token on every use and, on detecting reuse of an old
  validator, revoke all of the account's sessions.
- **FR-008**: The system MUST allow per-device logout (revokes the presented refresh token).
- **FR-009**: The system MUST expose the authenticated account's profile (id, name, e-mail, verified, created at).
- **FR-010**: Errors MUST follow RFC 9457 (`application/problem+json`) with a stable `code` and, for validation,
  per-field `errors`.
- **FR-011**: The API MUST accept CORS from the configured front end (`APP_WEB_ORIGIN`).
- **FR-012**: The API MUST expose `/health` for availability checks.

### Key Entities

- **User (account)**: the person who owns a journal — name, unique e-mail, password hash, e-mail verification,
  created at.
- **Session / Trust (device session)**: per-device refresh series — public selector, digest of the current and
  previous validator, expiration; belongs to a User.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of acceptance scenarios covered by native E2E tests and by the Bruno collection, both
  green.
- **SC-002**: A person creates the account and reaches the authenticated profile with a single registration call
  (no extra login step).
- **SC-003**: No response, log or database row exposes a password or refresh token in clear text.
- **SC-004**: Login responses for a non-existent account and for a wrong password are indistinguishable in body
  and status.

## Assumptions

- E-mail verification and password recovery are left for a later feature (the column already exists).
- Social login (Google/Apple) is out of scope for M1.
- The front end (Next.js) stores the refresh token securely (Next's own httpOnly cookie) — detailed in the
  front-end feature.
- Per-IP rate limiting on login/registration with the native `RateLimit` middleware (worker shared
  memory).
