# Quickstart: User authentication

```bash
cp .env.example .env
sed -i '' "s/^AUTH_JWT_SECRET=$/AUTH_JWT_SECRET=$(openssl rand -hex 32)/" .env   # macOS sed
docker compose up -d                     # Postgres + API (migrations on start) → http://localhost:8787
```

## Testing

```bash
docker compose run --rm api-test                         # native Bootgly suite (Unit + E2E)
cd bruno/dear-you && npx @usebruno/cli run --env local   # Bruno collection
```

## Manual flow

```bash
curl -s localhost:8787/v1/auth/register -H 'Content-Type: application/json' \
  -d '{"name":"Ana","email":"ana@dearyou.test","password":"segredo-forte-1"}'
curl -s localhost:8787/v1/auth/me -H "Authorization: Bearer <access_token>"
curl -s localhost:8787/v1/auth/refresh -H 'Content-Type: application/json' -d '{"refresh_token":"<refresh_token>"}'
curl -s -o /dev/null -w '%{http_code}\n' localhost:8787/v1/auth/logout -H 'Content-Type: application/json' -d '{"refresh_token":"<refresh_token>"}'
```
