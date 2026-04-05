---
phase: 12-hardening-dx
plan: 01
subsystem: developer-experience
tags: [dx, install, artisan, env, idempotent, seeder]
dependency_graph:
  requires: []
  provides: [saas:install-command, documented-env-examples]
  affects: [backend/app/Console/Commands/SaasInstallCommand.php, backend/database/seeders/DevSeeder.php, backend/database/seeders/DatabaseSeeder.php, backend/.env.example, .env.example]
tech_stack:
  added: []
  patterns: [idempotent-command, firstOrCreate-seeder, artisan-command-components]
key_files:
  created:
    - backend/app/Console/Commands/SaasInstallCommand.php
    - backend/database/seeders/DevSeeder.php
    - .env.example
  modified:
    - backend/database/seeders/DatabaseSeeder.php
    - backend/.env.example
decisions:
  - saas:install uses Command::FAILURE return code and twoColumnDetail output for missing required env vars
  - DevSeeder uses firstOrCreate keyed on email for idempotent re-runs
  - DatabaseSeeder no longer auto-calls DevSeeder — demo users only via --demo flag or explicit db:seed --class=DevSeeder
  - storage:link step checks file_exists() and is_link() before calling Artisan to handle both symlinks and regular files
metrics:
  duration: ~10min
  completed_date: "2026-04-04"
  tasks_completed: 2
  files_changed: 5
---

# Phase 12 Plan 01: saas:install Command and .env Documentation Summary

saas:install artisan command with idempotent env validation, migration, seeding, Filament assets, and storage symlink steps; plus fully documented .env.example files for root and backend.

## What Was Built

### Task 1: SaasInstallCommand

Created `backend/app/Console/Commands/SaasInstallCommand.php` — a six-step idempotent install command:

- **Step 0** — Validates required env vars (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `REDIS_HOST`, `QUEUE_CONNECTION`). Exits `Command::FAILURE` with `twoColumnDetail` output for each missing variable. Warns (but continues) for optional vars (`REVENUECAT_API_KEY`, `REVENUECAT_WEBHOOK_SECRET`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`).
- **Step 1** — Generates `APP_KEY` via `Artisan::call('key:generate')` only if `APP_KEY` is not already set (idempotent).
- **Step 2** — Runs `migrate --force` (migrations are inherently idempotent).
- **Step 3** — Seeds demo users via `DevSeeder` only when `--demo` flag is passed or user confirms interactively (skipped if `--force` without `--demo`).
- **Step 4** — Publishes Filament assets via `filament:assets` (idempotent — overwrites).
- **Step 5** — Creates storage symlink via `storage:link` only if `public/storage` does not already exist (idempotent).
- **Step 6** — Runs `config:clear` then `config:cache`.

Updated `DevSeeder.php` to use `firstOrCreate` keyed on `email` so re-running never creates duplicates.

Updated `DatabaseSeeder.php` to remove the auto-call to DevSeeder — demo users are now seeded only on demand.

### Task 2: Documented .env.example Files

**Root `.env.example`** — Full rewrite with section headers (Domain, Ports, Database, MinIO, pgAdmin) and inline comments for every variable.

**`backend/.env.example`** — Full rewrite with 15 labeled sections and one-line comments above every variable:
1. Application — APP_NAME through BCRYPT_ROUNDS
2. Logging — LOG_CHANNEL through LOG_LEVEL
3. Database — DB_CONNECTION through DB_PASSWORD
4. Sessions — SESSION_DRIVER through SESSION_DOMAIN
5. Broadcasting & WebSockets (Reverb) — BROADCAST_CONNECTION through VITE_REVERB_SCHEME
6. Filesystem & Storage — FILESYSTEM_DISK, STORAGE_DISK, AWS_*, DO_SPACES_CDN_ENDPOINT, MINIO_*, MAX_UPLOAD_SIZE_MB, SIGNED_URL_EXPIRY_MINUTES
7. Queue — QUEUE_CONNECTION
8. Cache — CACHE_STORE, CACHE_PREFIX
9. Redis — REDIS_CLIENT through REDIS_PORT
10. Mail — MAIL_MAILER through MAIL_FROM_NAME
11. Frontend — FRONTEND_URL, VITE_APP_NAME
12. Search (Meilisearch) — SCOUT_DRIVER, MEILISEARCH_HOST, MEILISEARCH_NO_ANALYTICS
13. Auth (Sanctum) — SANCTUM_STATEFUL_DOMAINS
14. CORS — CORS_ALLOWED_ORIGINS
15. RevenueCat — REVENUECAT_API_KEY, REVENUECAT_WEBHOOK_SECRET, RC_ENTITLEMENT_PREMIUM

Added missing variables: `STORAGE_DISK`, `DO_SPACES_CDN_ENDPOINT`, `MINIO_ROOT_USER`, `MINIO_ROOT_PASSWORD`, `FORWARD_MINIO_PORT`, `FORWARD_MINIO_CONSOLE_PORT`, `MAX_UPLOAD_SIZE_MB`, `SIGNED_URL_EXPIRY_MINUTES`, and all Reverb variables.

## Commits

| Task | Commit | Description |
|------|--------|-------------|
| 1 | cde3c40 | feat(12-01): add saas:install command with env validation and idempotent steps |
| 2 | d151cb7 | docs(12-01): fully document all env variables in both .env.example files |

## Deviations from Plan

None - plan executed exactly as written.

## Known Stubs

None — the `saas:install` command is fully implemented. DevSeeder creates real users with hashed passwords.

## Self-Check: PASSED

- `backend/app/Console/Commands/SaasInstallCommand.php` — FOUND
- `backend/database/seeders/DevSeeder.php` — FOUND  
- `backend/database/seeders/DatabaseSeeder.php` — FOUND
- `.env.example` — FOUND
- `backend/.env.example` — FOUND
- Commit cde3c40 — FOUND
- Commit d151cb7 — FOUND
