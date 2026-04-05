# Phase 1: Laravel Foundation - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-02
**Phase:** 01-laravel-foundation
**Areas discussed:** Dev environment tool, Sanctum token storage, Phase 1 queue driver, Default database

---

## Dev Environment Tool

| Option | Description | Selected |
|--------|-------------|----------|
| Laravel Sail | Official Laravel Docker wrapper. `./vendor/bin/sail up`. Publishes docker/ dir. Pre-configured for MySQL/PostgreSQL + Mailpit. | ✓ |
| Custom docker-compose.yml | Bare docker-compose with app, DB, Mailpit. `docker compose up`. More control, no vendor binary dependency. | |

**User's choice:** Laravel Sail

---

## Sail Services (follow-up)

| Option | Description | Selected |
|--------|-------------|----------|
| Minimal: app + MySQL + Mailpit | Only what Phase 1 needs. Redis added in Phase 4. | |
| Full from day one: + Redis + Meilisearch | Include Redis and Meilisearch upfront even though they're not used until later phases. Avoids later env change. | ✓ |
| You decide | Claude picks reasonable defaults. | |

**User's choice:** Full from day one — app + PostgreSQL + Mailpit + Redis + Meilisearch

---

## Sanctum Token Storage

| Option | Description | Selected |
|--------|-------------|----------|
| localStorage | Token in localStorage, injected via Axios interceptor. Works identically on web and Capacitor. Standard for SPA + mobile hybrid. | ✓ |
| httpOnly cookies (SPA mode) | Laravel SPA mode with CSRF + session cookies. More secure against XSS on web but doesn't work in Capacitor native — would require token fallback for mobile. | |

**User's choice:** localStorage with `Authorization: Bearer` Axios interceptor

---

## Phase 1 Queue Driver

| Option | Description | Selected |
|--------|-------------|----------|
| sync | Emails sent synchronously. Zero setup, no worker needed. Fine for dev template. | ✓ |
| database queue driver | Jobs queued to DB. Requires running `queue:work`. More realistic to prod but adds dev friction. | |
| log driver | Jobs logged, not sent. Emails don't arrive in mail catcher. | |

**User's choice:** sync

---

## Default Database

| Option | Description | Selected |
|--------|-------------|----------|
| MySQL | Most common in Forge/shared hosting. Widest Laravel community familiarity. | |
| PostgreSQL | More feature-rich. Sail supports it. Preferred for new projects. | ✓ |
| SQLite for dev, MySQL for prod | No Sail DB container needed for dev. Simpler local setup but dev/prod divergence risk. | |

**User's choice:** PostgreSQL

---

## Claude's Discretion

- Users table migration fields (only auth fields in Phase 1, no subscription columns)
- Mailpit SMTP wired in `.env.example`
- Sanctum token expiration defaults
- `/api/v1` versioning prefix used from the start

## Deferred Ideas

None
