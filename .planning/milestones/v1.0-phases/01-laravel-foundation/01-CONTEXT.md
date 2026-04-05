# Phase 1: Laravel Foundation - Context

**Gathered:** 2026-04-02
**Status:** Ready for planning

<domain>
## Phase Boundary

Laravel 11 API running with Sanctum token authentication: register, email verification, login, logout, and password reset — all working end-to-end via API. Plus a containerized dev environment (app, database, mail catcher, Redis) that any developer can spin up with a single command on a fresh machine.

Vue SPA, account settings, subscriptions, and all other layers are out of scope for this phase.

</domain>

<decisions>
## Implementation Decisions

### Dev Environment

- **D-01:** Use **Laravel Sail** as the container wrapper (`./vendor/bin/sail up`). Official Laravel tooling — simplest onboarding for developers cloning the template.
- **D-02:** Configure Sail with the **full service set from day one**: app, PostgreSQL, Mailpit, Redis, and Meilisearch. Redis is not used until Phase 4 (Horizon), but including it now avoids an environment change later. Same reasoning for Meilisearch.

### Database

- **D-03:** Template defaults to **PostgreSQL**. Sail's docker-compose will use the `pgsql` service. Migrations must be compatible with PostgreSQL (no MySQL-specific syntax).

### Sanctum Token Storage

- **D-04:** Tokens stored in **localStorage**, injected via Axios `Authorization: Bearer` interceptor. Applies consistently to both web SPA and Capacitor native apps — no dual-mode auth complexity. httpOnly cookies are not used (breaks Capacitor).

### Queue Driver (Phase 1)

- **D-05:** Use **`sync` queue driver** in Phase 1. Verification and password reset emails are sent synchronously. No queue worker process needed in dev. Redis queue driver is configured in Phase 4 when Horizon arrives.

### Claude's Discretion

- Users table migration fields beyond Laravel defaults — Claude adds fields needed for Phase 1 auth only (no subscription columns yet; those arrive in Phase 4)
- Mail configuration: Mailpit SMTP details wired in `.env.example`
- Sanctum token expiration and token abilities — standard Laravel defaults are fine
- API versioning prefix (`/api/v1`) — use this from the start per requirements

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Requirements

- `.planning/REQUIREMENTS.md` — AUTH-01 through AUTH-07 (Phase 1 auth requirements), DEVENV-01, DEVENV-02 (Phase 1 dev environment requirements)

### Product Specs

- `docs/PDR.md` — Product Requirements Document; §3.1 Stack table, §3.2 Key architectural decisions, §5.2 Dev setup flow
- `docs/implementation-plan.md` — Phase 1 section: Backend, DX tasks; also shows what is explicitly deferred to later phases

### Project Context

- `.planning/PROJECT.md` — Constraints section (no Inertia.js, no Cashier), Key Decisions table

No external ADRs or framework-specific specs referenced.

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets

- None — greenfield repo. No existing code to reuse.

### Established Patterns

- None yet — Phase 1 establishes the foundation patterns that subsequent phases will follow.

### Integration Points

- Phase 2 (Vue SPA Shell) consumes the auth API endpoints produced here
- Phase 4 (Subscriptions Backend) adds Redis to the Sail config and switches queue driver to Redis

</code_context>

<specifics>
## Specific Ideas

- Developer onboarding: `sail up` → visit app → everything works. No manual steps.
- Token flow: login response → localStorage → every subsequent Axios request carries the Bearer token automatically.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>

---

*Phase: 01-laravel-foundation*
*Context gathered: 2026-04-02*
