# Dear You — guia para agentes

- Leia `.specify/memory/constitution.md` antes de mudar qualquer coisa; toda feature começa em `specs/` (Spec Kit).
- `apps/api` é um projeto Bootgly montado no kit oficial (`bootgly/bootgly.kit:1.4.17`) como `projects/DearYou`.
  As regras do Bootgly (arquitetura, estilo, testes) estão em `/bootgly/projects/.agents/rules/` dentro da imagem:
  `docker compose run --rm --entrypoint sh api -c 'cat /bootgly/projects/.agents/rules/*.md'` (após o primeiro start).
  Nunca adivinhe assinaturas do Bootgly: leia o fonte pinado em `/bootgly/Bootgly/` na imagem.
- Comandos Bootgly rodam no container: `docker compose run --rm --entrypoint bootgly api <cmd>`.
- Definition of done da API: `lint check` limpo, `docker compose run --rm api-test` verde, Bruno verde.
- `apps/web`: Next.js 16 — leia `apps/web/AGENTS.md` (docs em `node_modules/next/dist/docs/`).
