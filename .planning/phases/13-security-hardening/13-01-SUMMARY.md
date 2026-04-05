---
phase: 13-security-hardening
plan: 01
subsystem: backend-security
tags: [security, auth, rate-limiting, sanctum, horizon, mass-assignment, webhooks]
dependency_graph:
  requires: []
  provides:
    - Rate-limited auth endpoints (login, register, forgot-password)
    - Expiring Sanctum tokens via SANCTUM_TOKEN_EXPIRATION
    - Timing-safe webhook signature comparison
    - Atomic webhook idempotency via firstOrCreate
    - Timing-safe pending email hash comparison
    - Locked-down User mass assignment
    - Environment-guarded DevSeeder
    - Superadmin-gated Horizon dashboard
    - Strong password validation defaults
  affects:
    - backend/app/Providers/AppServiceProvider.php
    - backend/routes/api.php
    - backend/app/Http/Requests/Auth/RegisterRequest.php
    - backend/app/Http/Requests/Auth/ResetPasswordRequest.php
    - backend/config/sanctum.php
    - backend/database/seeders/DatabaseSeeder.php
    - backend/app/Providers/HorizonServiceProvider.php
    - backend/.env.testing
    - backend/app/Http/Controllers/Api/V1/Webhook/RevenueCatWebhookController.php
    - backend/app/Http/Controllers/Api/V1/Account/VerifyPendingEmailController.php
    - backend/app/Models/User.php
    - backend/app/Filament/Resources/UserResource.php
tech_stack:
  added: []
  patterns:
    - RateLimiter::for named rate limiters applied via throttle middleware
    - Password::defaults() with letters/numbers/uncompromised enforced globally
    - hash_equals for all security-sensitive string comparisons
    - WebhookEvent::firstOrCreate for race-safe idempotency
    - forceFill()->save() for admin-only fields bypassing fillable guard
key_files:
  created: []
  modified:
    - backend/app/Providers/AppServiceProvider.php
    - backend/routes/api.php
    - backend/app/Http/Requests/Auth/RegisterRequest.php
    - backend/app/Http/Requests/Auth/ResetPasswordRequest.php
    - backend/config/sanctum.php
    - backend/database/seeders/DatabaseSeeder.php
    - backend/app/Providers/HorizonServiceProvider.php
    - backend/.env.testing
    - backend/app/Http/Controllers/Api/V1/Webhook/RevenueCatWebhookController.php
    - backend/app/Http/Controllers/Api/V1/Account/VerifyPendingEmailController.php
    - backend/app/Models/User.php
    - backend/app/Filament/Resources/UserResource.php
decisions:
  - Auth endpoints rate-limited at 5/min per email+IP using named RateLimiter::for definitions
  - Password::defaults() configured globally in AppServiceProvider with letters, numbers, uncompromised
  - SANCTUM_TOKEN_EXPIRATION env var controls token TTL, defaulting to 10080 minutes (7 days)
  - Horizon gate uses is_superadmin === true instead of email whitelist
  - DevSeeder wrapped in environment('local', 'testing') guard to prevent production execution
  - hash_equals used for both webhook signature and pending email hash comparisons
  - WebhookEvent::firstOrCreate replaces check-then-insert pattern for atomic idempotency
  - Admin-only fields (subscription_override, banned_at, ban_reason) removed from fillable; UserResource uses forceFill()->save()
  - .env.testing APP_KEY rotated to unique value
metrics:
  duration: "~15 minutes"
  completed_date: "2026-04-04"
  tasks_completed: 2
  files_modified: 12
---

# Phase 13 Plan 01: Backend Security Hardening Summary

Hardened backend auth, tokens, webhooks, mass assignment, seeders, and password rules by fixing CRITICAL/HIGH security findings from the tech lead review.

## What Was Built

### Task 1: Rate limiting, password rules, token expiry, Horizon gate, DevSeeder guard, APP_KEY

- **AppServiceProvider**: Added `RateLimiter::for` definitions for `login`, `register`, `forgot-password` — each limited to 5 requests/min per `email|IP`. Added `Password::defaults()` with `min(8)->letters()->numbers()->uncompromised()`.
- **routes/api.php**: Applied `throttle:login`, `throttle:register`, `throttle:forgot-password` middleware to the three public auth endpoints.
- **RegisterRequest + ResetPasswordRequest**: Changed password rule from `'min:8'` to `Password::defaults()`.
- **config/sanctum.php**: Changed `'expiration' => null` to `'expiration' => (int) env('SANCTUM_TOKEN_EXPIRATION', 10080)` — tokens now expire after 7 days by default.
- **DatabaseSeeder**: Wrapped `DevSeeder::class` call in `app()->environment('local', 'testing')` guard.
- **HorizonServiceProvider**: Replaced email whitelist gate with `$user?->is_superadmin === true`.
- **.env.testing**: Rotated APP_KEY from the previously committed value to a fresh random key.

### Task 2: Timing-safe comparisons, webhook idempotency, mass assignment lockdown

- **RevenueCatWebhookController**: Changed `!==` comparison to `hash_equals($webhookSecret, ...)` for timing-safe signature verification. Replaced `where()->first()` + `create()` pattern with `WebhookEvent::firstOrCreate(...)` + `wasRecentlyCreated` check for atomic idempotency.
- **VerifyPendingEmailController**: Changed `sha1($user->pending_email) !== $hash` to `! hash_equals(sha1(...), $hash)`.
- **User.php**: Removed `subscription_override`, `banned_at`, `ban_reason` from `$fillable` — these are admin-only fields.
- **UserResource.php**: Updated `overrideSubscription` and `toggleBan` actions to use `forceFill([...])->save()` instead of `update([...])`.

## Commits

| Task | Commit | Description |
|------|--------|-------------|
| Task 1 | 16b1831 | feat(13-01): rate limiting, password rules, token expiry, Horizon gate |
| Task 2 | c82faf3 | fix(13-01): timing-safe comparisons, atomic idempotency, locked fillable |

## Deviations from Plan

None — plan executed exactly as written.

The DatabaseSeeder in the worktree was an older version (pre-Phase 12). The plan's guard logic was applied to the updated version from the main repo that correctly calls DevSeeder.

## Known Stubs

None.

## Self-Check: PASSED
