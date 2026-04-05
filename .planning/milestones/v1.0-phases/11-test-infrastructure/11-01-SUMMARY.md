---
phase: 11-test-infrastructure
plan: "01"
subsystem: testing
tags: [phpunit, factories, fakes, sanctum, revenuecat, storage]

requires:
  - phase: 04-subscriptions-backend
    provides: Subscription model with status constants and lifecycle methods
  - phase: 08-async-ai-jobs
    provides: GenerationFactory with pending/processing/completed/failed states

provides:
  - backend/.env.testing with test-isolated environment config
  - SubscriptionFactory with 6 lifecycle states (active, trial, expired, gracePeriod, billingRetry, cancelled)
  - Enhanced UserFactory with 7 states (subscribed, onTrial, expired, banned, superadmin, withOverrideGrant, withOverrideRevoke)
  - RevenueCatFake intercepting Http calls to RC API with configurable responses
  - StorageFake wrapping Storage::fake for the configured disk
  - TestCase base with RefreshDatabase, authenticatedUser, and actingAsUser helpers

affects: [12-auth-tests, 13-subscription-tests, all subsequent test phases]

tech-stack:
  added: []
  patterns:
    - RevenueCatFake uses Http::fake() with URL pattern matching against config('revenuecat.api_base_url')
    - UserFactory subscription states use afterCreating to create related Subscription records
    - TestCase.authenticatedUser applies factory states by method name via dynamic dispatch
    - StorageFake delegates to config('storage.disk') so test disk matches app disk config

key-files:
  created:
    - backend/.env.testing
    - backend/database/factories/SubscriptionFactory.php
    - backend/app/Fakes/RevenueCatFake.php
    - backend/app/Fakes/StorageFake.php
  modified:
    - backend/phpunit.xml
    - backend/database/factories/UserFactory.php
    - backend/tests/TestCase.php

key-decisions:
  - "SubscriptionFactory default state is active/premium — most tests needing a subscription want the happy path"
  - "UserFactory subscription states use afterCreating not state — Subscription is a separate model created post-user"
  - "RevenueCatFake re-registers Http::fake() on each withSubscriber/shouldFail call to capture current subscribers map"
  - "TestCase uses RefreshDatabase at base level — all test classes get clean DB without repeating the trait"

requirements-completed: [TEST-01, TEST-02, TEST-03, TEST-04, TEST-05]

duration: 3min
completed: 2026-04-03
---

# Phase 11 Plan 01: Test Infrastructure Summary

**PHPUnit test foundation with factory lifecycle states, RevenueCatFake intercepting HTTP calls, StorageFake, and TestCase auth helpers**

## Performance

- **Duration:** 3 min
- **Started:** 2026-04-03T18:53:26Z
- **Completed:** 2026-04-03T18:55:48Z
- **Tasks:** 2
- **Files modified:** 7

## Accomplishments

- Created `.env.testing` with test-isolated database, queue (sync), mail (array), and storage (testing disk) config
- Built `SubscriptionFactory` with 6 lifecycle states covering all subscription scenarios tests will need
- Enhanced `UserFactory` with 7 states (subscribed/onTrial/expired/banned/superadmin/withOverrideGrant/withOverrideRevoke)
- Created `RevenueCatFake` that intercepts all HTTP calls to the RC API base URL, supporting per-user subscriber configs and failure simulation
- Created `StorageFake` delegating to `config('storage.disk')` so tests use the configured disk name
- Updated base `TestCase` with `RefreshDatabase`, `authenticatedUser()`, and `actingAsUser()` helpers

## Task Commits

1. **Task 1: .env.testing, phpunit.xml, SubscriptionFactory, enhanced UserFactory** - `0c20459` (feat)
2. **Task 2: RevenueCatFake, StorageFake, TestCase helpers** - `4049bca` (feat)

**Plan metadata:** (docs commit — see below)

## Files Created/Modified

- `backend/.env.testing` — Test environment with DB_DATABASE=testing, QUEUE_CONNECTION=sync, STORAGE_DISK=testing
- `backend/phpunit.xml` — Added BROADCAST_CONNECTION=log and STORAGE_DISK=testing env vars
- `backend/database/factories/SubscriptionFactory.php` — 6 lifecycle states for subscription testing
- `backend/database/factories/UserFactory.php` — 7 user states; subscription states use afterCreating
- `backend/app/Fakes/RevenueCatFake.php` — Http::fake targeting RC API; withSubscriber/shouldFail/webhookPayload
- `backend/app/Fakes/StorageFake.php` — Storage::fake() wrapper returning the fake disk instance
- `backend/tests/TestCase.php` — RefreshDatabase, authenticatedUser, actingAsUser helpers

## Decisions Made

- SubscriptionFactory default state is active/premium — most tests wanting a subscription need the happy path
- UserFactory subscription states use `afterCreating` not `state` — Subscription is a separate model that must be created after the User record exists
- `RevenueCatFake` re-registers `Http::fake()` on each `withSubscriber`/`shouldFail` call to capture the current subscribers map (closures capture by value at registration time)
- `TestCase` includes `RefreshDatabase` at the base level so all test subclasses automatically get a clean database state

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- All test infrastructure is in place for subsequent test phases
- `RevenueCatFake` and `StorageFake` are ready to use in any feature test via `App\Fakes\RevenueCatFake::setUp()` and `App\Fakes\StorageFake::setUp()`
- `authenticatedUser(['subscribed'])` pattern established for API tests needing auth + subscription state

## Self-Check: PASSED

- FOUND: backend/.env.testing
- FOUND: backend/database/factories/SubscriptionFactory.php
- FOUND: backend/app/Fakes/RevenueCatFake.php
- FOUND: backend/app/Fakes/StorageFake.php
- FOUND: .planning/phases/11-test-infrastructure/11-01-SUMMARY.md
- FOUND commit 0c20459 (task 1)
- FOUND commit 4049bca (task 2)

---
*Phase: 11-test-infrastructure*
*Completed: 2026-04-03*
