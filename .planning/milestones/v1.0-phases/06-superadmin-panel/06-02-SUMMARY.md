---
phase: 06-superadmin-panel
plan: 02
subsystem: admin
tags: [filament, php, laravel, impersonation, ban, subscription-override]

requires:
  - phase: 06-01
    provides: Filament installation, AdminPanelProvider, superadmin User model columns

provides:
  - Filament UserResource with searchable/filterable user table
  - Inline actions: subscription override, impersonation (filament-impersonate), ban/unban
  - SubscriptionsRelationManager showing full subscription history per user
  - GenerationsRelationManager with Phase 8 placeholder and Schema guard
  - Horizon navigation link in Filament sidebar
  - Generation placeholder model and User.generations() HasMany relation

affects: [phase-08-async-ai-jobs]

tech-stack:
  added: [stechstudio/filament-impersonate, lab404/laravel-impersonate]
  patterns:
    - Filament table actions with modal forms for destructive operations
    - RelationManager with canViewForRecord Schema guard for future tables
    - filament-impersonate package for session-based user impersonation

key-files:
  created:
    - backend/app/Filament/Resources/UserResource.php
    - backend/app/Filament/Resources/UserResource/Pages/ListUsers.php
    - backend/app/Filament/Resources/UserResource/Pages/EditUser.php
    - backend/app/Filament/Resources/UserResource/RelationManagers/SubscriptionsRelationManager.php
    - backend/app/Filament/Resources/UserResource/RelationManagers/GenerationsRelationManager.php
    - backend/app/Models/Generation.php
  modified:
    - backend/app/Models/User.php
    - backend/app/Providers/Filament/AdminPanelProvider.php

key-decisions:
  - "filament-impersonate (stechstudio) used instead of Filament built-in impersonation — built-in route not available in Filament 3 panel setup"
  - "GenerationsRelationManager uses Schema::hasTable('generations') guard in canViewForRecord to gracefully hide the tab until Phase 8"
  - "CreateUser page removed — admins cannot create users from Filament; users self-register via the SPA"
  - "Ban action revokes all Sanctum tokens immediately via $record->tokens()->delete()"

patterns-established:
  - "Filament action with ->requiresConfirmation() + modal form for destructive operations (ban, override)"
  - "TernaryFilter::make() for boolean column filtering; queries() callback for computed boolean (banned_at IS NOT NULL)"
  - "canViewForRecord with Schema::hasTable() to conditionally show relation managers for future tables"

requirements-completed: [ADM-01, ADM-02, ADM-03, ADM-04, ADM-05, ADM-06]

duration: 25min
completed: 2026-04-03
---

# Phase 06 Plan 02: Superadmin Panel — UserResource Summary

**Filament UserResource with subscription override, session impersonation (lab404/filament-impersonate), ban/unban with token revocation, subscription history relation manager, and Horizon nav link**

## Performance

- **Duration:** ~25 min
- **Started:** 2026-04-03T11:30:00Z
- **Completed:** 2026-04-03T11:55:00Z
- **Tasks:** 2
- **Files modified:** 8

## Accomplishments

- UserResource with searchable/filterable table (name, email, admin status, override, subscription, ban, verified)
- Three inline table actions: subscription override (grant/revoke/none), impersonation via filament-impersonate, ban/unban with ban reason form and token revocation
- SubscriptionsRelationManager showing all subscription history sorted by purchase date
- GenerationsRelationManager with "Coming in Phase 8" placeholder (hidden until generations table exists via Schema guard)
- Horizon navigation item in Filament sidebar under "System" group linking to /horizon
- Generation placeholder model and User.generations() HasMany relation added

## Task Commits

1. **Task 1: UserResource with table, filters, search, and inline actions** - `eae088c` (feat)
2. **Task 2: Subscription and generations relation managers, Horizon nav link** - `daa16c2` (feat)

**Plan metadata:** (docs commit follows)

## Files Created/Modified

- `backend/app/Filament/Resources/UserResource.php` - Full UserResource with columns, filters, 3 actions, relation managers
- `backend/app/Filament/Resources/UserResource/Pages/ListUsers.php` - List page, no create action
- `backend/app/Filament/Resources/UserResource/Pages/EditUser.php` - Edit page with delete action
- `backend/app/Filament/Resources/UserResource/RelationManagers/SubscriptionsRelationManager.php` - Subscription history table
- `backend/app/Filament/Resources/UserResource/RelationManagers/GenerationsRelationManager.php` - Phase 8 placeholder with Schema guard
- `backend/app/Models/Generation.php` - Placeholder model for future Phase 8 work
- `backend/app/Models/User.php` - Added Impersonate trait, generations() relation
- `backend/app/Providers/Filament/AdminPanelProvider.php` - Added Horizon NavigationItem

## Decisions Made

- **filament-impersonate package**: Filament 3 does not provide a built-in impersonation route (`filament.admin.auth.impersonate`). Used `stechstudio/filament-impersonate` (which wraps `lab404/laravel-impersonate`) as the plan explicitly specifies this fallback. The `Impersonate::make()` action handles session takeover and redirect.
- **GenerationsRelationManager guard**: `canViewForRecord` with `Schema::hasTable('generations')` prevents Filament from querying a non-existent table until Phase 8 implements the generations table.
- **No CreateUser page**: CreateUser.php removed — admin panel is read/manage only; user creation happens through self-registration in the SPA.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Impersonate route not available in Filament 3**
- **Found during:** Task 1 (UserResource impersonate action)
- **Issue:** `route('filament.admin.auth.impersonate', ...)` throws "Route not defined" — Filament 3 does not expose this built-in route
- **Fix:** Installed `stechstudio/filament-impersonate` package (plan explicitly specified as fallback approach). Used `STS\FilamentImpersonate\Tables\Actions\Impersonate::make()` action class instead. Added `Lab404\Impersonate\Models\Impersonate` trait to User model.
- **Files modified:** backend/app/Filament/Resources/UserResource.php, backend/app/Models/User.php, backend/composer.json
- **Verification:** `artisan route:list --name=impersonate` shows `filament-impersonate.leave` route registered
- **Committed in:** eae088c (Task 1 commit)

---

**Total deviations:** 1 auto-fixed (1 blocking issue per Rule 3)
**Impact on plan:** Necessary substitution — plan explicitly anticipated this path. No scope creep.

## Issues Encountered

- Impersonation uses a Livewire-based redirect (the filament-impersonate package) rather than a plain URL action — this is correct behavior for session-based impersonation within Filament's Livewire context.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- All ADM requirements satisfied (ADM-01 through ADM-06)
- Filament admin panel is fully functional at api.saas.test/admin
- Phase 8 (async AI jobs) will replace the GenerationsRelationManager placeholder with real data
- Superadmin user can be created via `php artisan make:filament-user` or seeded directly

---
*Phase: 06-superadmin-panel*
*Completed: 2026-04-03*
