---
phase: 04-subscriptions-backend
plan: 01
subsystem: infra
tags: [laravel-horizon, redis, revenuecat, postgresql, migrations, queue]

# Dependency graph
requires:
  - phase: 01-laravel-foundation
    provides: Laravel app bootstrap, User model, database connection
  - phase: 02.1-project-restructure-https-dev-domains
    provides: backend/ directory layout, Docker Compose with pgsql and redis services
provides:
  - Laravel Horizon installed with webhooks queue supervisor (production + local)
  - config/revenuecat.php with API key, webhook secret, base URL, and entitlement mapping
  - users.revenuecat_id nullable unique column migration
  - subscriptions table migration with user_id FK, entitlement_ids JSON, store, status, indexes
  - webhook_events table migration with event_id unique (idempotency), payload JSON, processed_at
  - QUEUE_CONNECTION=redis default in .env.example
  - RevenueCat env vars documented in .env.example
affects:
  - 04-02 (webhook ingestion depends on webhook_events and subscriptions tables)
  - 04-03 (HasActiveSubscription middleware depends on subscriptions table and revenuecat config)
  - 05-revenuecat-web-billing (uses entitlement mapping from config/revenuecat.php)

# Tech tracking
tech-stack:
  added: [laravel/horizon v5.45, laravel/sentinel v1.1]
  patterns:
    - Horizon supervisor named supervisor-webhooks with webhooks + default queue
    - Entitlement mapping via semantic gate names (premium) → RC entitlement IDs via env vars
    - Idempotent webhook processing via event_id unique index
    - Composite index on [user_id, status] for common subscription queries

key-files:
  created:
    - backend/config/revenuecat.php
    - backend/config/horizon.php
    - backend/database/migrations/2026_04_02_133413_add_revenuecat_id_to_users_table.php
    - backend/database/migrations/2026_04_02_133417_create_subscriptions_table.php
    - backend/database/migrations/2026_04_02_133417_create_webhook_events_table.php
  modified:
    - backend/composer.json
    - backend/composer.lock
    - backend/.env.example

key-decisions:
  - "Horizon supervisor named supervisor-webhooks (not supervisor-1) to clearly scope webhook queue processing"
  - "entitlements mapping uses semantic keys (premium) resolved to RC entitlement IDs via env vars — no code changes needed per environment"
  - "webhook_events.event_id unique index is the idempotency key for RC webhook deduplication (CONTEXT.md D-02)"
  - "subscriptions.entitlement_ids stored as JSON array to support multiple RC entitlements per subscription"

patterns-established:
  - "RevenueCat config accessed via config('revenuecat.entitlements.premium') pattern"
  - "Horizon supervisor names are role-specific (supervisor-webhooks) not generic (supervisor-1)"

requirements-completed: [SUB-01, DEVENV-03]

# Metrics
duration: 25min
completed: 2026-04-02
---

# Phase 04 Plan 01: Subscriptions Backend Infrastructure Summary

**Laravel Horizon with webhooks queue, three RevenueCat database migrations, and config/revenuecat.php entitlement mapping — subscription backend foundation ready**

## Performance

- **Duration:** ~25 min
- **Started:** 2026-04-02T13:34:00Z
- **Completed:** 2026-04-02T13:59:00Z
- **Tasks:** 3
- **Files modified:** 8

## Accomplishments
- Laravel Horizon v5.45 installed with `supervisor-webhooks` processing `webhooks` and `default` queues in both production (max 5 processes) and local (max 3 processes) environments with 3 retries and 60s timeout
- `config/revenuecat.php` created with API key, webhook secret, api_base_url, and entitlements mapping (`premium` → `RC_ENTITLEMENT_PREMIUM` env var, defaulting to `'pro'`)
- Three database migrations created and successfully applied: `users.revenuecat_id` (nullable, unique), `subscriptions` table (user FK, JSON entitlements, store, status, expires_at index, composite `[user_id, status]` index), `webhook_events` table (unique `event_id` for idempotency, JSON payload, `processed_at` nullable)

## Task Commits

Each task was committed atomically:

1. **Task 1: Install Horizon and configure Redis queue** - `43ca1db` (feat)
2. **Task 2: Create config/revenuecat.php** - `d50e423` (feat)
3. **Task 3: Create database migrations** - `af73662` (feat)

**Plan metadata:** TBD (docs: complete plan)

## Files Created/Modified
- `backend/config/horizon.php` - Horizon config with supervisor-webhooks, tries:3, timeout:60 for both environments
- `backend/config/revenuecat.php` - RevenueCat API config with entitlement mapping
- `backend/composer.json` - Added laravel/horizon ^5.45 dependency
- `backend/.env.example` - QUEUE_CONNECTION=redis, REVENUECAT_API_KEY, REVENUECAT_WEBHOOK_SECRET, RC_ENTITLEMENT_PREMIUM
- `backend/database/migrations/2026_04_02_133413_add_revenuecat_id_to_users_table.php` - Adds nullable unique revenuecat_id to users
- `backend/database/migrations/2026_04_02_133417_create_subscriptions_table.php` - Full subscriptions schema with indexes
- `backend/database/migrations/2026_04_02_133417_create_webhook_events_table.php` - Webhook events with idempotency key

## Decisions Made
- Horizon supervisor named `supervisor-webhooks` instead of the default `supervisor-1` to clearly express its role in webhook processing
- Entitlement mapping uses semantic gate names (`premium`) resolved to RC entitlement IDs via env vars (`RC_ENTITLEMENT_PREMIUM`), allowing products to swap RC IDs per environment without code changes (CONTEXT.md D-10)
- `webhook_events.event_id` carries a unique index as the primary idempotency mechanism for RevenueCat webhook deduplication (CONTEXT.md D-02)

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed backend .env DB credentials mismatch blocking migrations**
- **Found during:** Task 3 (database migrations)
- **Issue:** backend/.env had `DB_DATABASE=saas_starter` and `DB_PASSWORD=password` but the running PostgreSQL container uses `saas` and `secret`
- **Fix:** Updated `backend/.env` credentials to match the running container; also updated `backend/.env.example` to use `saas` / `secret` as correct defaults
- **Files modified:** backend/.env (gitignored, not committed), backend/.env.example
- **Verification:** `php artisan migrate` ran all 8 migrations successfully
- **Committed in:** Part of Task 3 — `.env.example` already committed in Task 1 commit

---

**Total deviations:** 1 auto-fixed (1 bug fix)
**Impact on plan:** Credential fix was necessary to run migrations. .env.example now reflects correct defaults matching the Docker Compose setup.

## Issues Encountered
- PHP container was not running when migrations were first attempted; started it via `docker compose up -d php` to enable artisan migrate via the container (host PHP could not reach the `pgsql` Docker hostname)
- Composer autoload needed refreshing after initial `horizon:install` failure due to missing class references

## User Setup Required
None — no external service configuration required at this stage. RevenueCat API credentials will be added when RevenueCat project is created (Phase 05).

## Next Phase Readiness
- All three migrations are applied and verified in the database
- `config/revenuecat.php` provides entitlement mapping ready for Plan 02 middleware
- Horizon is installed and configured; Plans 02/03 can dispatch jobs to the `webhooks` queue
- Plan 04-02 (webhook ingestion controller and job) can proceed immediately

## Self-Check: PASSED

- FOUND: backend/config/horizon.php
- FOUND: backend/config/revenuecat.php
- FOUND: 3 migration files (revenuecat_id, subscriptions, webhook_events)
- FOUND: .planning/phases/04-subscriptions-backend/04-01-SUMMARY.md
- FOUND: Commits 43ca1db, d50e423, af73662

---
*Phase: 04-subscriptions-backend*
*Completed: 2026-04-02*
