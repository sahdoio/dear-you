# Feature Specification: Autenticação de usuários

**Feature Branch**: `001-user-auth`

**Created**: 2026-12-11

**Status**: Approved

**Input**: User description: "Autenticação de usuários (cadastro, login, refresh, logout, perfil) — primeiro módulo do Dear You, testado via Bruno e suíte nativa."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Criar conta (Priority: P1)

Uma pessoa nova informa nome, e-mail e senha e passa a ter uma conta no Dear You, já autenticada para começar
a escrever.

**Why this priority**: sem conta não existe diário pessoal; é a porta de entrada do produto.

**Independent Test**: enviar um cadastro válido e verificar que a conta foi criada e que credenciais de acesso
foram devolvidas.

**Acceptance Scenarios**:

1. **Given** um e-mail ainda não cadastrado, **When** a pessoa envia nome, e-mail e senha válidos, **Then** a
   conta é criada (201), o perfil é devolvido sem a senha e um par de tokens (acesso + renovação) é emitido.
2. **Given** um e-mail já cadastrado (em qualquer caixa, ex.: `Ana@x.com` vs `ana@x.com`), **When** alguém tenta
   cadastrá-lo de novo, **Then** recebe 409 e nenhuma conta nova é criada.
3. **Given** dados inválidos (e-mail malformado, senha com menos de 8 caracteres, nome vazio), **When** o
   cadastro é enviado, **Then** recebe 422 com os erros por campo.

---

### User Story 2 - Entrar e ver o próprio perfil (Priority: P1)

Uma pessoa com conta entra com e-mail e senha e acessa rotas protegidas, começando pelo próprio perfil.

**Why this priority**: sem login não há retorno ao diário; é parte do MVP junto com o cadastro.

**Independent Test**: com uma conta existente, fazer login e chamar o perfil com o token de acesso.

**Acceptance Scenarios**:

1. **Given** uma conta existente, **When** a pessoa envia credenciais corretas, **Then** recebe 200 com perfil e
   tokens.
2. **Given** senha errada **ou** e-mail inexistente, **When** tenta entrar, **Then** recebe a mesma resposta 401
   (`invalid_credentials`), sem revelar qual parte falhou.
3. **Given** um token de acesso válido, **When** consulta o perfil, **Then** recebe 200 com id, nome, e-mail e
   data de criação.
4. **Given** um token ausente, malformado, adulterado ou expirado, **When** consulta o perfil, **Then** recebe
   401.

---

### User Story 3 - Manter a sessão e sair (Priority: P2)

O app mantém a pessoa logada renovando o acesso sem pedir a senha de novo, e permite sair do dispositivo.

**Why this priority**: tokens de acesso são curtos por segurança; sem renovação a experiência quebra a cada
15 minutos.

**Independent Test**: usar o token de renovação para obter um novo par; reutilizar o antigo deve falhar; sair
invalida a renovação.

**Acceptance Scenarios**:

1. **Given** um token de renovação válido, **When** o app pede renovação, **Then** recebe um novo par e o token
   de renovação anterior deixa de valer (rotação).
2. **Given** um token de renovação já rotacionado sendo reapresentado (sinal de roubo), **When** é usado,
   **Then** a renovação falha com 401 e **todas** as sessões da conta são revogadas.
3. **Given** uma sessão ativa, **When** a pessoa sai (logout) com seu token de renovação, **Then** recebe 204 e
   esse token não renova mais. Logout é idempotente.

### Edge Cases

- E-mail com espaços nas pontas ou maiúsculas → normalizado (trim + minúsculas) antes de gravar/comparar.
- Corpo não-JSON ou JSON inválido → 422 (campos obrigatórios ausentes), nunca 500.
- Senha muito longa (> 1024 caracteres) → 422 (evita abuso do hashing).
- Nome com mais de 120 caracteres → 422.
- Token de renovação malformado ou desconhecido → 401 `invalid_refresh_token`.
- Reenvio do token **imediatamente anterior** em até 5 s após a rotação (retry de rede / abas concorrentes) →
  401 `invalid_refresh_token` **sem** revogar (janela de tolerância do `Trust`); fora dela, ou um token mais
  antigo, conta como reuso.
- Token de acesso assinado com outra chave ou com `alg` diferente → 401.
- Rota inexistente → 404 em `application/problem+json`.
- Banco indisponível → 503/500 em problem+json, sem vazar detalhes internos em produção.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O sistema MUST permitir cadastro com nome (1–120), e-mail válido (≤ 254) e senha (8–1024).
- **FR-002**: O sistema MUST garantir unicidade de e-mail sem diferenciar maiúsculas/minúsculas.
- **FR-003**: O sistema MUST armazenar senhas apenas como hash Argon2id.
- **FR-004**: O sistema MUST autenticar por e-mail + senha com resposta e tempo uniformes para conta
  inexistente e senha errada.
- **FR-005**: O sistema MUST emitir token de acesso JWT (HS256) com validade de 15 minutos contendo `sub`
  (id da conta), `email`, `iat`, `exp`, `iss`.
- **FR-006**: O sistema MUST emitir token de renovação opaco (seletor + validador) válido por 30 dias,
  persistido apenas como digest.
- **FR-007**: O sistema MUST rotacionar o token de renovação a cada uso e, ao detectar reuso de um validador
  antigo, revogar todas as sessões da conta.
- **FR-008**: O sistema MUST permitir logout por dispositivo (revoga o token de renovação apresentado).
- **FR-009**: O sistema MUST expor o perfil da conta autenticada (id, nome, e-mail, verificado, criado em).
- **FR-010**: Erros MUST seguir RFC 9457 (`application/problem+json`) com `code` estável e, em validação,
  `errors` por campo.
- **FR-011**: A API MUST aceitar CORS do front-end configurado (`APP_WEB_ORIGIN`).
- **FR-012**: A API MUST expor `/health` para verificação de disponibilidade.

### Key Entities

- **User (conta)**: pessoa dona de um diário — nome, e-mail único, hash de senha, verificação de e-mail,
  criado em.
- **Session / Trust (sessão de dispositivo)**: série de renovação por dispositivo — seletor público, digest do
  validador atual e do anterior, expiração; pertence a um User.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% dos cenários de aceitação cobertos por testes E2E nativos e pela coleção Bruno, ambos
  verdes.
- **SC-002**: Uma pessoa cria a conta e chega ao perfil autenticado em uma única chamada de cadastro
  (sem etapa extra de login).
- **SC-003**: Nenhuma resposta, log ou linha do banco expõe senha ou token de renovação em claro.
- **SC-004**: Respostas de login com conta inexistente e com senha errada são indistinguíveis no corpo e no
  status.

## Assumptions

- Verificação de e-mail e recuperação de senha ficam para uma feature seguinte (a coluna já existe).
- Login social (Google/Apple) fora do escopo do M1.
- O front-end (Next.js) guarda o token de renovação de forma segura (cookie httpOnly do próprio Next) —
  detalhado na feature de front-end.
- Rate limiting por IP em login/cadastro com o middleware nativo `RateLimit` (memória compartilhada do
  worker).
