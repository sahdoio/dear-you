# Tasks: Modular Clean Architecture for the API

- [x] T001 Constitution v2.0.0, AGENTS.md, CLAUDE.md and `dear-you-architecture` skill describe the rules
- [x] T002 `Modules/Auth/Domain`: Account, Grant, Session, Rotation, Failure; ports Accounts and Tokens
- [x] T003 `Modules/Auth/App/UseCases`: RegisterAccount, AuthenticateAccount, RefreshSession, EndSession, ShowProfile
- [x] T004 `Modules/Auth/Infra`: Persistence\Accounts, Persistence\Models\User, Security\Tokens, Security\Keys, Container
- [x] T005 `Modules/Shared/App/Http/Controller` + Auth controllers/resources moved to `Modules/Auth/App/Http`
- [x] T006 Router, project boot and E2E fixtures point to the new namespaces; old folders removed
- [x] T007 Unit tests for every use case with in-memory port fakes
- [x] T008 `lint check`, native suite, Bruno and web Playwright green; no Bootgly I/O import in Domain/UseCases
