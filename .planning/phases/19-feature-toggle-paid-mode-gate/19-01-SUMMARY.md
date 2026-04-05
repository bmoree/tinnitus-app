---
phase: 19-feature-toggle-paid-mode-gate
plan: 01
subsystem: api
tags: [feature-flag, middleware, config, pinia, vue-router]

requires:
  - phase: 04-subscriptions-backend
    provides: EnsureUserIsEntitled middleware, entitlement system
  - phase: 05-subscriptions-frontend
    provides: RevenueCat SDK integration, subscription store, BillingSection
  - phase: 18-mobile-app-store-readiness
    provides: AppSetting model, AppConfigController, config store
provides:
  - PAID_MODE_ENABLED env-based feature flag with DB override
  - Middleware bypass for entitlement checks when paid mode is off
  - paid:enable and paid:disable artisan commands
  - Client-side nav/router/settings gating based on paid_mode
affects: []

tech-stack:
  added: []
  patterns: [feature-flag-gating, middleware-bypass, nav-filtering]

key-files:
  created:
    - backend/app/Console/Commands/PaidEnableCommand.php
    - backend/app/Console/Commands/PaidDisableCommand.php
    - backend/tests/Feature/Config/AppConfigTest.php
    - backend/tests/Feature/Middleware/EnsureUserIsEntitledPaidModeTest.php
    - backend/tests/Feature/Console/PaidToggleCommandTest.php
  modified:
    - backend/.env.example
    - backend/config/app.php
    - backend/app/Http/Middleware/EnsureUserIsEntitled.php
    - backend/app/Http/Controllers/Api/V1/AppConfigController.php
    - clients/vue/src/nav.config.ts
    - clients/vue/src/router/index.ts
    - clients/vue/src/pages/SettingsPage.vue
    - clients/vue/src/components/AppSidebar.vue
    - clients/vue/src/components/BottomTabs.vue
    - clients/vue/src/components/MobileNav.vue
    - backend/tests/Unit/Middleware/EnsureUserIsEntitledTest.php
    - backend/tests/Feature/Subscription/SubscriptionMiddlewareTest.php

key-decisions:
  - "Adapted plan to work with existing AppSetting DB model from Phase 18 — config('app.paid_mode') env var as fallback, DB setting as primary"
  - "Artisan commands update both .env file AND app_settings DB row for consistency"
  - "Used existing config store instead of creating separate appConfig store — avoid store proliferation"
  - "All three nav components (AppSidebar, BottomTabs, MobileNav) filter items by requiresPaidMode"
  - "RevenueCat SDK init and subscription hydration skipped entirely when paid mode is off"

patterns-established:
  - "Feature flag pattern: env var fallback -> DB override -> config endpoint -> client store -> UI gating"
  - "Nav item filtering: requiresPaidMode field on NavItem interface, computed filteredNavItems in nav components"

requirements-completed: []

duration: 15min
completed: 2026-04-04
---

# Phase 19: Feature Toggle — Paid Mode Gate Summary

**PAID_MODE_ENABLED feature flag with server-side middleware bypass, artisan toggle commands, and client-side nav/router/settings gating**

## Performance

- **Duration:** 15 min
- **Tasks:** 3
- **Files modified:** 17

## Accomplishments
- Server-side paid mode gate: EnsureUserIsEntitled middleware bypasses all entitlement checks when paid mode is off
- Artisan commands (paid:enable / paid:disable) toggle both .env and DB, clear config cache
- Client-side gating: Upgrade nav hidden, /upgrade redirects to dashboard, BillingSection hidden, RevenueCat SDK skipped

## Task Commits

1. **Task 1: Backend config, middleware bypass, config endpoint** - `53f9324` (feat)
2. **Task 2: Artisan paid:enable and paid:disable commands** - `6cbdb0f` (feat)
3. **Task 3: Client nav gating, router guard, settings conditional** - `e718876` (feat)

## Files Created/Modified
- `backend/.env.example` - Added PAID_MODE_ENABLED=false
- `backend/config/app.php` - Added paid_mode config key
- `backend/app/Http/Middleware/EnsureUserIsEntitled.php` - Early return when paid_mode is false
- `backend/app/Http/Controllers/Api/V1/AppConfigController.php` - Falls back to config when no DB setting
- `backend/app/Console/Commands/PaidEnableCommand.php` - Toggles paid mode on
- `backend/app/Console/Commands/PaidDisableCommand.php` - Toggles paid mode off
- `clients/vue/src/nav.config.ts` - Added requiresPaidMode to NavItem and Upgrade item
- `clients/vue/src/router/index.ts` - Config fetch before auth, paid mode guard, conditional RC init
- `clients/vue/src/pages/SettingsPage.vue` - BillingSection conditional on paidMode
- `clients/vue/src/components/AppSidebar.vue` - Filter nav items by paid mode
- `clients/vue/src/components/BottomTabs.vue` - Filter nav items by paid mode
- `clients/vue/src/components/MobileNav.vue` - Filter nav items by paid mode

## Decisions Made
- Adapted to existing AppSetting DB model (Phase 18) — env var is fallback, DB row is primary source for config endpoint
- Artisan commands update both .env AND DB for consistency across restart scenarios
- Reused existing config store rather than creating separate appConfig store
- Updated existing middleware tests (EnsureUserIsEntitledTest, SubscriptionMiddlewareTest) to set paid_mode=true since they test enforcement behavior

## Deviations from Plan

### Auto-fixed Issues

**1. AppConfigController location — adapted to existing architecture**
- **Found during:** Task 1
- **Issue:** Plan specified creating AppConfigController in Config/ subdirectory, but it already exists at Api/V1/AppConfigController.php with DB-driven config
- **Fix:** Updated existing controller to fall back to config('app.paid_mode') when no DB setting exists
- **Verification:** AppConfigTest passes all 4 tests

**2. Config store reuse — avoided duplicate store**
- **Found during:** Task 3
- **Issue:** Plan specified creating new appConfig store, but existing config store already fetches paid_mode from same endpoint
- **Fix:** Used existing useConfigStore with config.paid_mode instead of creating useAppConfigStore
- **Verification:** All nav components and router use configStore.config?.paid_mode

**3. Existing test compatibility — added paid_mode=true setUp**
- **Found during:** Task 1 verification
- **Issue:** Existing EnsureUserIsEntitled and SubscriptionMiddleware tests expected 403 but got 200 because paid_mode defaults to false
- **Fix:** Added setUp() with config(['app.paid_mode' => true]) to both test classes
- **Verification:** Both test classes pass (minus 1 pre-existing revoke override failure)

---

**Total deviations:** 3 auto-fixed (architecture adaptation)
**Impact on plan:** All deviations necessary to integrate with existing code. No scope creep.

## Issues Encountered
None

## User Setup Required
None - PAID_MODE_ENABLED=false is the default in .env.example. Run `php artisan paid:enable` when ready to activate monetization.

## Next Phase Readiness
- Paid mode gate complete — template consumers can launch in free mode and flip to paid when ready
- No further phases depend on this feature

---
*Phase: 19-feature-toggle-paid-mode-gate*
*Completed: 2026-04-04*
