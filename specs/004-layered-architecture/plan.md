# Implementation Plan: Modular Clean Architecture for the API

**Branch**: `004-layered-architecture` | **Date**: 2026-12-11 | **Spec**: [spec.md](./spec.md)

## Summary

Move `apps/api` from `Auth/ + Controllers/ + Models/ + Resources/` to `Modules/Auth/{Domain,App,Infra}` plus
`Modules/Shared/`. Introduce `Accounts` and `Tokens` ports, five use cases returning domain values or a
`Failure` enum, and a per-module `Container` that opens the transaction, wires adapters and runs a use case.

## Target Structure

```text
apps/api/Modules/
├── Shared/App/Http/Controller.php      # parse, validate (422), fail() → RFC 9457 problem
└── Auth/
    ├── Domain/
    │   ├── Account.php  Grant.php  Session.php  Rotation.php  Failure.php
    │   └── Ports/Accounts.php  Ports/Tokens.php
    ├── App/
    │   ├── UseCases/RegisterAccount.php  AuthenticateAccount.php  RefreshSession.php  EndSession.php  ShowProfile.php
    │   └── Http/Controllers/{Registrations,Sessions,Profiles}.php  Http/Resources/Users.php
    └── Infra/
        ├── Container.php                # composition root + unit of work
        ├── Persistence/Accounts.php     # implements Ports\Accounts (native Users store + ORM)
        ├── Persistence/Models/User.php
        ├── Security/Tokens.php          # implements Ports\Tokens (JWT + Trust)
        └── Security/Keys.php            # per-worker JWT signer from AUTH_JWT_SECRET
```

## Design decisions

- **Failure enum instead of exceptions** for expected outcomes (EmailTaken, InvalidCredentials,
  InvalidRefreshToken, RefreshTokenReused, Unauthenticated): the controller maps it to the problem *after* the
  transaction commits — required by the theft-revocation rule of 001.
- **Container owns the transaction**: `run(UseCase::class, Closure)` opens `$Database->transact()`, builds the
  adapters on the `Transaction`, instantiates the use case and passes it to the closure.
- **Grant keeps `Redactable`** (Bootgly ABI, side-effect free) — allowed by principle IV.
- Input shape validation (422) stays in controllers; e-mail normalization is a domain rule (`Account::normalize`).

## Constitution Check

| Principle | Status |
| --- | --- |
| I Spec-driven | ✅ this folder |
| II English only | ✅ |
| IV Modular Clean Architecture | ✅ this refactor implements it |
| VI Tests in two layers | ✅ E2E + Bruno unchanged; new use case unit tests |

## Complexity Tracking

| Addition | Why | Simpler alternative rejected |
| --- | --- | --- |
| Per-module `Container` | Wires adapters to the request transaction in one place | Wiring in each controller would leak persistence into delivery |
