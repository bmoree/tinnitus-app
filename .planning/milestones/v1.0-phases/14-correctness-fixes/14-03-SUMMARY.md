---
phase: 14-correctness-fixes
plan: "03"
subsystem: infrastructure
tags: [docker, nginx, horizon, redis, filament]
dependency_graph:
  requires: []
  provides: [horizon-worker, redis-auth, nginx-upload-limit, generations-admin]
  affects: [compose.yaml, docker/nginx/default.conf, GenerationsRelationManager]
tech_stack:
  added: []
  patterns: [horizon-worker-service, redis-requirepass, filament-relation-manager]
key_files:
  created: []
  modified:
    - compose.yaml
    - .env.example
    - docker/nginx/default.conf
    - backend/app/Filament/Resources/UserResource/RelationManagers/GenerationsRelationManager.php
decisions:
  - Redis healthcheck updated to use -a flag with REDIS_PASSWORD to match requirepass command
  - canViewForRecord() method removed entirely (parent returns true by default)
metrics:
  duration: "5 minutes"
  completed: "2026-04-04"
  tasks: 2
  files: 4
requirements:
  - SC-07
  - SC-08
  - SC-11
  - SC-12
  - SC-13
---

# Phase 14 Plan 03: Infrastructure and Admin Panel Correctness Summary

**One-liner:** Horizon worker added to Docker compose, Redis password-protected via requirepass, Nginx upload limit aligned to 50M, and GenerationsRelationManager replaced with real type/status/timestamp columns.

## Tasks Completed

| Task | Description | Commit | Files |
|------|-------------|--------|-------|
| 1 | Add Horizon worker service and secure Redis | be7e086 | compose.yaml, .env.example |
| 2 | Align Nginx upload limit and fix GenerationsRelationManager | 50bd74d | docker/nginx/default.conf, GenerationsRelationManager.php |

## What Was Built

### Task 1: Horizon Worker + Redis Security

Added a `horizon` service to `compose.yaml` that runs `php artisan horizon` using the same PHP Docker image. This processes all queued jobs (RevenueCat webhooks, generation jobs, push notifications) in the dev environment, mirroring the Forge daemon pattern used in production.

Redis is now password-protected via `redis-server --requirepass "${REDIS_PASSWORD:-secret}"`. The Redis healthcheck was updated to pass `-a "${REDIS_PASSWORD:-secret}"` to `redis-cli ping` so the health check continues to work. `REDIS_PASSWORD=secret` was added to `.env.example`.

### Task 2: Nginx Upload Limit + GenerationsRelationManager

`client_max_body_size` in `docker/nginx/default.conf` changed from 100M to 50M to match the app's upload validation limit. This eliminates the inconsistency where Nginx would accept files that Laravel would reject.

`GenerationsRelationManager` replaced the Phase 8 stub with real columns: `id` (truncated with tooltip), `type` (badge), `status` (badge with color coding: success/info/gray/danger), `created_at`, and `completed_at`. The `Schema::hasTable()` guard in `canViewForRecord()` was removed since the generations table is guaranteed to exist after Phase 8 migrations — the method was deleted entirely to rely on the parent's default `true` return.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 2 - Missing critical functionality] Updated Redis healthcheck to use password**
- **Found during:** Task 1
- **Issue:** The plan specified adding `--requirepass` to Redis command but the healthcheck `redis-cli ping` would fail without authentication once the password is set
- **Fix:** Updated healthcheck to `redis-cli -a "${REDIS_PASSWORD:-secret}" ping`
- **Files modified:** compose.yaml
- **Commit:** be7e086

## Known Stubs

None — all placeholder content removed, real data wired.

## Self-Check: PASSED

- compose.yaml has horizon service: FOUND
- compose.yaml has requirepass: FOUND
- docker/nginx/default.conf has 50M: FOUND
- GenerationsRelationManager has status/type/completed_at columns: FOUND
- No "Phase 8" placeholder text: CONFIRMED (grep -c returns 0)
- Commits be7e086 and 50bd74d: FOUND
