---
phase: 06-superadmin-panel
plan: 01
subsystem: backend
tags: [filament, superadmin, ban, subscription-override, middleware]
dependency_graph:
  requires: []
  provides: [filament-admin-panel, superadmin-gate, ban-enforcement, subscription-override]
  affects: [backend/app/Models/User.php, backend/bootstrap/app.php]
tech_stack:
  added: [filament/filament ^3.3]
  patterns: [FilamentUser interface, canAccessPanel gate, Eloquent accessor override]
key_files:
  created:
    - backend/app/Providers/Filament/AdminPanelProvider.php
    - backend/database/migrations/2026_04_03_000001_add_superadmin_columns_to_users_table.php
    - backend/app/Http/Middleware/EnsureUserIsNotBanned.php
  modified:
    - backend/app/Models/User.php
    - backend/app/Http/Controllers/Api/V1/Auth/LoginController.php
    - backend/bootstrap/app.php
    - backend/bootstrap/providers.php
    - backend/composer.json
    - backend/composer.lock
decisions:
  - Filament uses web guard (session auth) not Sanctum tokens — authGuard('web') set in AdminPanelProvider
  - Ban middleware appended to api group — applies to all API requests without explicit route decoration
  - subscription_override column uses string values null/grant/revoke — simple and readable without an Enum
  - is_superadmin/banned_at/subscription_override hidden from API serialization to prevent data leakage
metrics:
  duration: "~3 minutes"
  completed_date: "2026-04-03"
  tasks_completed: 2
  files_changed: 10
---

# Phase 06 Plan 01: Filament Installation and Superadmin Foundation Summary

Filament 3 installed with session-auth superadmin gate; User model extended with is_superadmin, subscription_override (grant/revoke), and ban columns; ban enforced at login and on every API request via middleware.

## Tasks Completed

| # | Task | Commit | Files |
|---|------|--------|-------|
| 1 | Install Filament 3, create AdminPanelProvider, add migration | 3b9521d | composer.json, AdminPanelProvider.php, migration, providers.php |
| 2 | Update User model, LoginController ban check, ban middleware | 1331f8d | User.php, LoginController.php, EnsureUserIsNotBanned.php, app.php |

## What Was Built

### Filament 3 Admin Panel

- Installed `filament/filament:^3.3` via Composer
- `AdminPanelProvider` created at `backend/app/Providers/Filament/AdminPanelProvider.php`
  - Path: `/admin`
  - Login page enabled (`->login()`)
  - Auth guard set to `web` (session-based, not Sanctum tokens)
  - Default Filament middleware stack retained
- Provider registered in `bootstrap/providers.php` with `array_filter` + `class_exists` pattern (preserves Horizon conditional)

### Database Migration

`2026_04_03_000001_add_superadmin_columns_to_users_table.php` adds four columns to the `users` table:

| Column | Type | Default | Purpose |
|--------|------|---------|---------|
| `is_superadmin` | boolean | false | Gates /admin access |
| `subscription_override` | string nullable | null | Force grant/revoke subscription |
| `banned_at` | timestamp nullable | null | Ban timestamp |
| `ban_reason` | text nullable | null | Human-readable ban reason |

### User Model Extensions

- Implements `\Filament\Models\Contracts\FilamentUser`
- `canAccessPanel()` returns `true` only when `is_superadmin === true`
- `getIsSubscribedAttribute()` checks `subscription_override` before falling back to relation
- `hasEntitlement()` checks `subscription_override` before checking RC subscription
- `getIsBannedAttribute()` returns `banned_at !== null`
- `is_superadmin`, `banned_at`, `ban_reason`, `subscription_override` all hidden from API serialization

### Ban Enforcement

**At login (`LoginController`):** After email verification check, if `$user->is_banned`, logout and return 403 with reason.

**On every API request (`EnsureUserIsNotBanned`):** Checks `$user->is_banned` on all authenticated API requests. If banned, revokes current token and returns 403. Safe for unauthenticated requests (null-checks user). Registered as `'not-banned'` alias and appended to the `api` middleware group in `bootstrap/app.php`.

## Verification

```
php artisan route:list --path=admin  →  3 Filament admin routes registered
php artisan migrate:status           →  superadmin migration shows [Ran]
canAccessPanel checks is_superadmin  →  confirmed in User.php
subscription_override in getIsSubscribedAttribute  →  confirmed
is_banned in LoginController         →  confirmed
EnsureUserIsNotBanned in bootstrap/app.php  →  confirmed
```

## Deviations from Plan

None - plan executed exactly as written. The providers.php file was corrected from the unconditional HorizonServiceProvider registration (created by `filament:install`) back to the conditional `class_exists` pattern used by the original file.

## Known Stubs

None.

## Self-Check: PASSED

- `backend/app/Providers/Filament/AdminPanelProvider.php` — FOUND
- `backend/database/migrations/2026_04_03_000001_add_superadmin_columns_to_users_table.php` — FOUND
- `backend/app/Http/Middleware/EnsureUserIsNotBanned.php` — FOUND
- `backend/app/Models/User.php` — FOUND (modified)
- `backend/bootstrap/app.php` — FOUND (modified)
- Commit 3b9521d — FOUND
- Commit 1331f8d — FOUND
