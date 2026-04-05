---
phase: 01-laravel-foundation
plan: 01
subsystem: infra
tags: [laravel, sail, docker, pgsql, redis, mailpit, meilisearch, sanctum, cors]

requires: []
provides:
  - Laravel 11 project skeleton with composer.json and artisan
  - Sail compose.yaml with pgsql, redis, mailpit, meilisearch services
  - .env and .env.example wired to Sail service hostnames
  - config/sanctum.php with env-based stateful domains
  - config/cors.php with supports_credentials=true
  - config/auth.php api guard using sanctum driver
affects:
  - 01-02-auth-endpoints
  - 01-03-migrations
  - all subsequent phases (foundation)

tech-stack:
  added:
    - laravel/framework ^11.31
    - laravel/sail ^1.56 (dev)
    - laravel/sanctum ^4.3
  patterns:
    - Sail service names as Docker network hostnames (pgsql, redis, mailpit, meilisearch)
    - Token-only Sanctum auth (no cookie/session) for SPA + Capacitor compatibility
    - QUEUE_CONNECTION=sync in Phase 1 (deferred to Redis in Phase 4)

key-files:
  created:
    - compose.yaml (Sail service definitions)
    - config/cors.php (CORS policy for API routes)
    - config/sanctum.php (stateful domains from env)
    - .env.example (documented env template with all Sail service names)
  modified:
    - composer.json (added laravel/sail, laravel/sanctum)
    - config/auth.php (added api guard with sanctum driver)
    - .env (DB_DATABASE=saas_starter, QUEUE_CONNECTION=sync, Sanctum vars)

key-decisions:
  - "Sail uses compose.yaml (not docker-compose.yml) — Laravel 11 standard; both filenames are supported by Docker Compose"
  - "Token-only Sanctum auth — no EnsureFrontendRequestsAreStateful middleware in api group (decision D-04 from CONTEXT.md)"
  - "CORS allowed_origins sourced from APP_URL env var for environment flexibility"
  - "QUEUE_CONNECTION=sync for Phase 1 (D-05 from CONTEXT.md) — no queue worker needed in dev"

patterns-established:
  - "Sail service names equal Docker network hostnames — always use service name in .env (pgsql, redis, mailpit, meilisearch)"
  - "All env variables must have a corresponding .env.example entry with a comment above each section"

requirements-completed:
  - DEVENV-01
  - DEVENV-02

duration: 10min
completed: 2026-04-02
---

# Phase 01 Plan 01: Laravel Foundation Summary

**Laravel 11 bootstrapped with Sail one-command dev environment (pgsql, redis, mailpit, meilisearch), Sanctum token auth configured, and CORS set for Vue SPA + Capacitor pattern.**

## Performance

- **Duration:** ~10 min
- **Started:** 2026-04-02T11:23:52Z
- **Completed:** 2026-04-02T11:33:52Z
- **Tasks:** 3
- **Files modified:** 8

## Accomplishments

- Fresh Laravel 11 project installed and committed to repo root without overwriting planning artifacts
- Sail configured with all four dev services declared in `compose.yaml` — a developer can run `./vendor/bin/sail up -d` immediately
- `.env` and `.env.example` wired with Sail service hostnames, sync queue, and Sanctum variables
- Sanctum installed with env-based stateful domains; CORS configured with `supports_credentials: true`; `config/auth.php` api guard set to sanctum driver

## Task Commits

Each task was committed atomically:

1. **Task 1: Create Laravel 11 project with Sail and all dev services** - `90b7d5c` (chore)
2. **Task 2: Configure .env and .env.example** - `39efe0f` (chore)
3. **Task 3: Configure Sanctum and CORS** - `af31d0a` (feat)
4. **.gitignore and README (supporting files)** - `0b6f6a7` (chore)

## Files Created/Modified

- `compose.yaml` - Sail service definitions: laravel.test, pgsql, redis, mailpit, meilisearch
- `composer.json` - Laravel 11 framework + laravel/sail (dev) + laravel/sanctum
- `config/cors.php` - CORS policy for api/* and sanctum/csrf-cookie; supports_credentials=true
- `config/sanctum.php` - Stateful domains from SANCTUM_STATEFUL_DOMAINS env var
- `config/auth.php` - Added api guard with sanctum driver
- `.env` - APP_NAME, DB_DATABASE=saas_starter, QUEUE_CONNECTION=sync, Sanctum vars
- `.env.example` - Fully documented template with Sail service names and section comments

## Decisions Made

- Sail generates `compose.yaml` (not `docker-compose.yml`) in Laravel 11 — this is correct and compatible with Docker Compose v2; no renaming needed
- Token-only Sanctum auth confirmed (decision D-04): `EnsureFrontendRequestsAreStateful` NOT added to api middleware group — tokens via Authorization Bearer header is the correct pattern for both Vue SPA and Capacitor
- `CORS allowed_origins` set from `APP_URL` env var rather than hardcoded `*` for security in staging/production environments
- Removed unused `use Laravel\Sanctum\Sanctum;` import from sanctum.php after simplifying the stateful domains expression

## Deviations from Plan

None — plan executed exactly as written. The `compose.yaml` vs `docker-compose.yml` naming is a Laravel 11 default, not a deviation — the task acceptance criteria checked service names in the compose file which all passed.

## Issues Encountered

None — all commands executed cleanly on first attempt.

## User Setup Required

None — no external service configuration required. All services run via Sail locally.

## Next Phase Readiness

- Laravel 11 project is in place and ready for Plan 01-02 (database migrations)
- All Sail services declared — `./vendor/bin/sail up -d` will bring up pgsql, redis, mailpit, meilisearch
- Sanctum token auth foundation set; Plan 01-03 (auth endpoints) can build on top

---
*Phase: 01-laravel-foundation*
*Completed: 2026-04-02*
