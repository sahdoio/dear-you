# Requirements Checklist: Autenticação de usuários

- [x] CHK001 Cada FR tem ao menos um caso E2E e uma request Bruno (FR-001…FR-012)
- [x] CHK002 Login com e-mail inexistente e senha errada devolvem corpo idêntico (E2E 2.1/2.2)
- [x] CHK003 Senha nunca aparece em respostas (E2E 1.2/2.4, Bruno 01/06)
- [x] CHK004 Senha em Argon2id e refresh em sha256 no banco (E2E 1.6)
- [x] CHK005 Rotação + reuso revoga todas as sessões (E2E 3.1–3.5, Bruno 08–11)
- [x] CHK006 Logout idempotente (E2E 4.2/4.4)
- [x] CHK007 Erros em application/problem+json com `code` estável (todas as rotas)
- [x] CHK008 CORS permite apenas `APP_WEB_ORIGIN` (E2E 5.2)
- [x] CHK009 Segredo JWT obrigatório (boot falha com < 32 bytes)
- [ ] CHK010 Rate limit de login/cadastro coberto por teste automatizado (pendente)
