# API reference

Base URL (local): http://localhost:8787. JSON in `snake_case`, versioned by route prefix.

## v1 — Authentication

| Method | Route | |
| --- | --- | --- |
| POST | `/v1/auth/register` | creates the account and returns a token pair |
| POST | `/v1/auth/login` | access token (JWT, 15 min) + refresh token (rotating, 30 days) |
| POST | `/v1/auth/refresh` | rotates the refresh token; reuse revokes every session of the account |
| POST | `/v1/auth/logout` | ends this device's session (idempotent) |
| GET | `/v1/auth/me` | profile of the authenticated user (Bearer) |
| GET | `/health` | healthcheck |

Full contract: [`openapi.yaml`](openapi.yaml). Spec: [Spec 001](https://github.com/sahdoio/dear-you/issues/6).

## Errors

Errors follow RFC 9457 (`application/problem+json`) with a stable machine `code`:
`validation_failed` (422, with per-field `errors`), `email_taken` (409), `invalid_credentials`,
`unauthenticated`, `invalid_refresh_token`, `refresh_token_reused` (401) and `not_found` (404).
