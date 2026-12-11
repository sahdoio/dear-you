# Data Model: Autenticação de usuários

## users
| Coluna | Tipo | Regras |
| --- | --- | --- |
| id | bigint identity PK | — |
| name | varchar(120) | not null, default `''`; 1–120 após trim |
| email | varchar(254) | not null, **unique**; gravado normalizado (trim + minúsculas) |
| password | varchar(255) | hash Argon2id (`$argon2id$…`), nunca exposto |
| email_verified_at | bigint null | epoch s; preenchido pela verificação (feature futura) |
| created_at | timestamp | default `CURRENT_TIMESTAMP` |

## trusts (sessões de dispositivo / refresh tokens)
| Coluna | Tipo | Regras |
| --- | --- | --- |
| id | bigint identity PK | — |
| selector | varchar(16) unique | metade pública do token (hex) — estável na série |
| verifier | varchar(64) | sha256 do validador atual |
| previous | varchar(64) null | sha256 do validador anterior (tolerância/reuso) |
| user_id | bigint FK → users.id | índice |
| rotated | bigint null | epoch s da última rotação |
| expires | bigint | epoch s |
| created_at | timestamp | default `CURRENT_TIMESTAMP` |

## Transições do refresh token
```
issue ──► [ativo: verifier=v1]
   rotate(v1) ──► [ativo: verifier=v2, previous=v1, rotated=t]
   rotate(v1) em ≤5s ──► recusado (sem efeito)
   rotate(v1) após 5s | rotate(v0) ──► THEFT: apaga todas as séries do usuário
   forget(v*) ──► série removida (logout)
   expires ≤ agora ──► série removida na próxima tentativa
```

## Token de acesso (JWT HS256)
`{ iss: "dear-you", sub: "<users.id>", email, iat, exp: iat+900 }` — validado pelo guard `JWT` com
`Policies(issuers: AUTH_JWT_ISSUER, subject: true)`.
