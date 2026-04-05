---
phase: 17-integration-tech-debt-closure
plan: 01
subsystem: payments
tags: [revenuecat, webhook, push-notifications, axios, sanctum, broadcasting]

# Dependency graph
requires:
  - phase: 04-subscriptions-backend
    provides: RevenueCat webhook pipeline, ProcessRevenueCatWebhook job, revenuecat_id column
  - phase: 05-subscriptions-frontend
    provides: RC SDK config, subscription store
  - phase: 13-security-hardening
    provides: EnsureUserIsEntitled middleware with 403+redirect response shape
provides:
  - revenuecat_id set on registration — subscription webhook pipeline fully operational
  - Axios 403 interceptor handles subscription redirect from EnsureUserIsEntitled
  - Push deep link targets valid /dashboard route
  - FCM channel conditionally included when firebase configured
  - user.{id} broadcast channel uses explicit sanctum guard
  - VITE_REVENUECAT_WEB_API_KEY documented in vue .env.example
affects:
  - phase: 18-mobile-app-store-readiness (push notifications)
  - phase: 19-feature-toggle-paid-mode-gate (entitlement middleware)

# Tech tracking
tech-stack:
  added: []
  patterns:
    - revenuecat_id set as (string) user.id immediately after user creation (two-step: create then update)
    - RevenueCatService falls back to (string) user.id when revenuecat_id is null (defense-in-depth)
    - period_type normalized to lowercase before persisting (RC sends uppercase NORMAL/TRIAL/INTRO)
    - Axios 403 interceptor uses lazy router import (same pattern as 401 handler) to avoid circular deps
    - 403 redirect validates startsWith('/') to prevent open redirect

key-files:
  created: []
  modified:
    - backend/app/Http/Controllers/Api/V1/Auth/RegisterController.php
    - backend/app/Jobs/ProcessRevenueCatWebhook.php
    - backend/app/Services/RevenueCatService.php
    - backend/app/Notifications/GenerationCompletedPush.php
    - backend/routes/channels.php
    - backend/tests/Feature/Auth/RegisterTest.php
    - clients/vue/src/lib/axios.ts
    - clients/vue/src/lib/push.ts
    - clients/vue/.env.example

key-decisions:
  - "revenuecat_id set to (string) user.id on registration via two-step create+update (ID not known before creation)"
  - "RevenueCatService falls back to user.id when revenuecat_id null — covers users created before SC-1 fix"
  - "period_type lowercased in both ProcessRevenueCatWebhook and RevenueCatService — RC sends uppercase, enum expects lowercase"
  - "Registration tests use safe password X7k!mQz3#wP9rL2v — avoids HIBP uncompromised() validation failure with password123"

patterns-established:
  - "RC period_type normalization: always strtolower() RC period_type values before persisting to Subscription model"
  - "Axios interceptor pattern: lazy router import via import('@/router/index') for both 401 and 403 handlers"

requirements-completed: [SC-1, SC-2, SC-3, SC-4, SC-5, SC-6, SC-7]

# Metrics
duration: 15min
completed: 2026-04-04
---

# Phase 17 Plan 01: Integration Tech Debt Closure Summary

**Seven v1.0 audit findings resolved: revenuecat_id now set on registration (fixing dead subscription pipeline), plus 403 interceptor, push deep link, FCM conditional, channel guard, and env var documentation**

## Performance

- **Duration:** ~15 min
- **Started:** 2026-04-04T14:50:00Z
- **Completed:** 2026-04-04T14:55:18Z
- **Tasks:** 2
- **Files modified:** 9

## Accomplishments

- Fixed SC-1 (HIGH severity): revenuecat_id now set on user registration — subscription webhook pipeline was entirely dead in production without this
- Fixed SC-3: Axios 403 interceptor handles `redirect` field from `EnsureUserIsEntitled`, navigating to `/upgrade` on subscription required errors
- Fixed SC-4: Push notification tap navigates to `/dashboard` (valid route) instead of non-existent `/generations/:id`
- Fixed SC-5: `GenerationCompletedPush::via()` conditionally includes FCM channel when `services.fcm.server_key` is configured
- Fixed SC-6: `user.{id}` broadcast channel now has explicit `guards:['sanctum']` (matching session channel)
- Fixed SC-2: `VITE_REVENUECAT_WEB_API_KEY` documented in `clients/vue/.env.example`
- SC-7 (MOB-12 emulator verification): accepted as documented in audit — requires physical device, not automatable

## Task Commits

1. **Task 1: Fix backend integration gaps** - `71b2c8a` (fix)
2. **Task 2: Fix frontend integration gaps** - `0db568b` (fix)

## Files Created/Modified

- `backend/app/Http/Controllers/Api/V1/Auth/RegisterController.php` - Sets revenuecat_id = (string) user.id after user creation
- `backend/app/Jobs/ProcessRevenueCatWebhook.php` - Normalizes period_type to lowercase before persisting
- `backend/app/Services/RevenueCatService.php` - Falls back to user.id when revenuecat_id null; normalizes period_type
- `backend/app/Notifications/GenerationCompletedPush.php` - Conditionally includes FCM channel via config check
- `backend/routes/channels.php` - Adds guards:['sanctum'] to user.{id} channel
- `backend/tests/Feature/Auth/RegisterTest.php` - Asserts revenuecat_id set on registration; uses safe password to pass uncompromised() check
- `clients/vue/src/lib/axios.ts` - 403 interceptor with relative-path redirect validation
- `clients/vue/src/lib/push.ts` - Push tap navigates to /dashboard with product update comment
- `clients/vue/.env.example` - VITE_REVENUECAT_WEB_API_KEY entry with descriptive comment

## Decisions Made

- Two-step create+update for revenuecat_id: user.id is only known after creation, cannot be passed to User::create
- Defense-in-depth fallback: `revenuecat_id ?? (string) user.id` in RevenueCatService covers existing users without revenuecat_id
- Safe test password `X7k!mQz3#wP9rL2v` used in registration tests to avoid HIBP breach check failing on `password123`

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed NORMAL uppercase period_type enum mismatch**
- **Found during:** Task 1 (backend integration gaps)
- **Issue:** RC webhook payloads send `period_type: "NORMAL"` (uppercase) but `SubscriptionPeriod` enum uses lowercase `'normal'` — Laravel's enum cast threw `ValueError` when loading subscriptions created from webhooks or RC API sync
- **Fix:** Added `strtolower()` normalization in both `ProcessRevenueCatWebhook::handleInitialPurchase` and `RevenueCatService::verifyAndSyncSubscription`
- **Files modified:** `backend/app/Jobs/ProcessRevenueCatWebhook.php`, `backend/app/Services/RevenueCatService.php`
- **Verification:** 16/16 `ProcessRevenueCatWebhookIntegrationTest` pass (previously 10 failures)
- **Committed in:** `71b2c8a` (Task 1 commit)

**2. [Rule 1 - Bug] Fixed RegisterTest using breached password**
- **Found during:** Task 1 (running RegisterTest to verify revenuecat_id assertion)
- **Issue:** Tests used `password123` which fails Laravel's `Password::uncompromised()` validator (HIBP breach check) — test was pre-existing failure, not caused by this plan
- **Fix:** Replaced with `X7k!mQz3#wP9rL2v` for the two registration success tests that go through password validation
- **Files modified:** `backend/tests/Feature/Auth/RegisterTest.php`
- **Verification:** 7/7 RegisterTest pass (previously 2 failures)
- **Committed in:** `71b2c8a` (Task 1 commit)

---

**Total deviations:** 2 auto-fixed (both Rule 1 bugs)
**Impact on plan:** Both fixes needed for tests to pass. No scope creep — directly blocking task verification.

## Issues Encountered

None beyond the two auto-fixed deviations above.

## User Setup Required

None - no external service configuration required beyond existing setup.

## Next Phase Readiness

- Subscription pipeline fully operational end-to-end: register → revenuecat_id set → webhook received → user resolved → subscription synced
- SPA subscription redirect path complete: EnsureUserIsEntitled 403 → Axios interceptor → `/upgrade` navigation
- Template is ready for Phase 18 (Mobile App Store Readiness) and Phase 19 (Feature Toggle: Paid Mode Gate)

---
*Phase: 17-integration-tech-debt-closure*
*Completed: 2026-04-04*
