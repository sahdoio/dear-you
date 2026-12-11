# Requirements Checklist: User authentication

- [x] CHK001 Each FR has at least one E2E case and one Bruno request (FR-001…FR-012)
- [x] CHK002 Login with an unknown e-mail and with a wrong password return an identical body (E2E 2.1/2.2)
- [x] CHK003 Password never appears in responses (E2E 1.2/2.4, Bruno 01/06)
- [x] CHK004 Password stored as Argon2id and refresh token as sha256 in the database (E2E 1.6)
- [x] CHK005 Rotation + reuse revokes all sessions (E2E 3.1–3.5, Bruno 08–11)
- [x] CHK006 Idempotent logout (E2E 4.2/4.4)
- [x] CHK007 Errors in application/problem+json with a stable `code` (all routes)
- [x] CHK008 CORS allows only `APP_WEB_ORIGIN` (E2E 5.2)
- [x] CHK009 JWT secret required (boot fails with < 32 bytes)
- [ ] CHK010 Login/registration rate limit covered by an automated test (pending)
