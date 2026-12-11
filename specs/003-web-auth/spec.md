# Feature Specification: Telas de autenticação no web

**Feature Branch**: `003-web-auth`

**Created**: 2026-12-11

**Status**: Approved

**Input**: User description: "Telas de auth no web — cadastro, login, área logada e logout no Next.js consumindo a API 001-user-auth."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Criar conta pelo site (Priority: P1)

Uma pessoa nova abre o Dear You, preenche nome, e-mail e senha e cai direto no seu diário, já logada.

**Why this priority**: é a porta de entrada do produto no web.

**Independent Test**: abrir `/cadastro`, enviar dados válidos e verificar que `/diario` mostra o nome da pessoa.

**Acceptance Scenarios**:

1. **Given** um e-mail novo, **When** a pessoa envia o cadastro válido, **Then** é redirecionada para `/diario`, que
   a cumprimenta pelo nome.
2. **Given** um e-mail já cadastrado, **When** envia o cadastro, **Then** permanece em `/cadastro` com a mensagem
   "Este e-mail já está cadastrado." no campo e-mail, e os campos nome/e-mail preservados (senha nunca).
3. **Given** dados inválidos (nome vazio, e-mail malformado, senha < 8), **When** envia, **Then** vê erros por campo
   em português, sem chamada à API.

---

### User Story 2 - Entrar e acessar a área logada (Priority: P1)

Uma pessoa com conta entra com e-mail e senha e acessa `/diario`; quem não está logado não acessa.

**Independent Test**: sem sessão, `/diario` redireciona para `/entrar`; após login válido, `/diario` abre.

**Acceptance Scenarios**:

1. **Given** credenciais corretas, **When** entra, **Then** vai para `/diario` (ou para a página que tentou abrir).
2. **Given** senha errada ou e-mail inexistente, **When** entra, **Then** vê "E-mail ou senha inválidos." sem
   indicar qual campo errou.
3. **Given** nenhuma sessão, **When** abre `/diario`, **Then** é redirecionada para `/entrar?next=/diario`.
4. **Given** sessão ativa, **When** abre `/entrar` ou `/cadastro`, **Then** é redirecionada para `/diario`.

---

### User Story 3 - Sessão contínua e sair (Priority: P2)

A sessão se renova sozinha enquanto o refresh token for válido; a pessoa pode sair a qualquer momento.

**Independent Test**: com o token de acesso expirado (cookie removido) e refresh válido, `/diario` continua
abrindo e um novo token de acesso é gravado; ao sair, `/diario` volta a exigir login.

**Acceptance Scenarios**:

1. **Given** token de acesso ausente/expirado e refresh válido, **When** abre uma página protegida, **Then** a
   sessão é renovada de forma transparente (rotação do refresh).
2. **Given** refresh inválido, expirado ou reusado, **When** abre uma página protegida, **Then** os cookies são
   apagados e a pessoa vai para `/entrar`.
3. **Given** sessão ativa, **When** clica em "Sair", **Then** a sessão é encerrada na API, os cookies são apagados e
   ela vai para `/entrar`.

### Edge Cases

- API fora do ar → mensagem "Não foi possível falar com o servidor. Tente de novo." (sem tela de erro).
- Limite de tentativas da API (429) → "Muitas tentativas. Aguarde um minuto e tente de novo."
- `next` só aceita caminhos internos (começam com `/` e não `//`) — evita open redirect.
- JavaScript desabilitado → formulários continuam funcionando (Server Actions com `<form action>`).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O web MUST oferecer `/cadastro`, `/entrar` e a área protegida `/diario`.
- **FR-002**: Tokens MUST ficar apenas em cookies `httpOnly`, `SameSite=Lax`, `Secure` em produção — nunca em
  `localStorage` nem acessíveis por JavaScript do cliente.
- **FR-003**: Toda chamada à API de auth MUST acontecer no servidor do Next (Server Actions / proxy) — o browser
  nunca vê o refresh token.
- **FR-004**: O web MUST validar os campos com as mesmas regras do contrato 001 antes de chamar a API.
- **FR-005**: O web MUST traduzir os `code` RFC 9457 da API para mensagens em português.
- **FR-006**: Rotas protegidas MUST renovar a sessão via refresh quando o access token estiver ausente ou a < 30 s
  de expirar.
- **FR-007**: Logout MUST revogar a sessão na API e apagar os cookies mesmo se a API falhar.

### Key Entities

- **Sessão web**: par de cookies `dy_access` (JWT, vida = `expires_in`) e `dy_refresh` (opaco, 30 dias).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Todos os cenários de aceitação cobertos por testes E2E (Playwright) verdes contra a stack real.
- **SC-002**: Nenhum token acessível via `document.cookie` (verificado em teste).
- **SC-003**: Do cadastro ao diário em uma única submissão.

## Assumptions

- O conteúdo do diário (`/diario`) é um placeholder até a feature do diário conversacional (M2).
- Verificação de e-mail e recuperação de senha ficam para a feature 002.
