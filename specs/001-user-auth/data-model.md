# Data Model: User authentication

## users
| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | — |
| name | varchar(120) | not null, default `''`; 1–120 after trim |
| email | varchar(254) | not null, **unique**; stored normalized (trim + lowercase) |
| password | varchar(255) | Argon2id hash (`$argon2id$…`), never exposed |
| email_verified_at | bigint null | epoch s; set by verification (future feature) |
| created_at | timestamp | default `CURRENT_TIMESTAMP` |

## trusts (device sessions / refresh tokens)
| Column | Type | Rules |
| --- | --- | --- |
| id | bigint identity PK | — |
| selector | varchar(16) unique | public half of the token (hex) — stable across the series |
| verifier | varchar(64) | sha256 of the current validator |
| previous | varchar(64) null | sha256 of the previous validator (grace/reuse) |
| user_id | bigint FK → users.id | indexed |
| rotated | bigint null | epoch s of the last rotation |
| expires | bigint | epoch s |
| created_at | timestamp | default `CURRENT_TIMESTAMP` |

## Refresh token transitions
```
issue ──► [active: verifier=v1]
   rotate(v1) ──► [active: verifier=v2, previous=v1, rotated=t]
   rotate(v1) within ≤5s ──► rejected (no effect)
   rotate(v1) after 5s | rotate(v0) ──► THEFT: deletes all of the user's series
   forget(v*) ──► series removed (logout)
   expires ≤ now ──► series removed on the next attempt
```

## Access token (JWT HS256)
`{ iss: "dear-you", sub: "<users.id>", email, iat, exp: iat+900 }` — validated by the `JWT` guard with
`Policies(issuers: AUTH_JWT_ISSUER, subject: true)`.
