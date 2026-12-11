# Feature Specification: Modular Clean Architecture for the API

**Feature Branch**: `004-layered-architecture`

**Created**: 2026-12-11

**Status**: Approved

**Input**: User decision: "Clean Architecture, modularized — each module with domain, app and infra. Use cases
(action pattern) hold the business rules; only use cases touch persistence, through repository ports inverted
into infra."

## Context

The 001-user-auth API grew as controllers + `Auth/` services + ORM models. Constitution v2.0.0 (principle IV)
now requires a modular Clean Architecture. This feature is a **behavior-preserving refactor**: no endpoint,
payload, status code or error `code` changes.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - API keeps working exactly as before (Priority: P1)

Clients (web app, Bruno) see no difference after the refactor.

**Independent Test**: the native E2E suite (26 cases), the Bruno collection and the web Playwright suite pass
unchanged against the refactored API.

**Acceptance Scenarios**:

1. **Given** the refactored API, **When** the existing E2E, Bruno and Playwright suites run, **Then** all pass
   without editing any assertion.

### User Story 2 - Business rules are testable without infrastructure (Priority: P1)

A developer can unit-test every auth use case with in-memory port fakes — no database, no HTTP server.

**Acceptance Scenarios**:

1. **Given** fakes of the `Accounts` and `Tokens` ports, **When** each use case runs, **Then** its success and
   failure branches are covered by unit tests.
2. **Given** a refresh token whose account no longer exists, **When** `RefreshSession` runs, **Then** every
   session of that user is revoked and `Failure::InvalidRefreshToken` is returned.

## Requirements *(mandatory)*

- **FR-001**: Code lives in `apps/api/Modules/<Module>/{Domain,App,Infra}`; shared code in `Modules/Shared/`.
- **FR-002**: Auth business rules live in use cases (`Modules/Auth/App/UseCases/`), one class each with a single
  public `execute()`.
- **FR-003**: Only use cases access persistence/security stores, through ports declared in
  `Modules/Auth/Domain/Ports/` and implemented in `Modules/Auth/Infra/`.
- **FR-004**: Controllers never touch the database; the module `Container` owns the transaction and wiring.
- **FR-005**: Expected business outcomes are returned as `Failure` enum cases (not thrown), so that a refresh
  token reuse revocation commits before the 401 is sent.
- **FR-006**: `Domain/` and `App/UseCases/` import no Bootgly I/O namespace (`Bootgly\ADI\Databases`, `Bootgly\WPI`).

## Success Criteria *(mandatory)*

- **SC-001**: `bootgly lint check` clean; native suite green (existing 26 E2E + new use case unit tests).
- **SC-002**: Bruno collection and web Playwright suite green with no assertion changes.
- **SC-003**: `grep` finds no `Bootgly\ADI\Databases` / `Bootgly\WPI` import under `Domain/` or `App/UseCases/`.
