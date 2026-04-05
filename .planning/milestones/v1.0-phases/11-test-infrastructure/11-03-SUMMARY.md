---
phase: 11-test-infrastructure
plan: 03
subsystem: backend-tests
tags: [testing, phpunit, unit-tests, models, services, middleware, events]
dependency_graph:
  requires: [11-01]
  provides: [unit-test-coverage]
  affects: [backend/tests/Unit]
tech_stack:
  added: []
  patterns: [RevenueCatFake-stateful-closure, config-resolved-entitlement-IDs]
key_files:
  created:
    - backend/tests/Unit/Models/UserModelTest.php
    - backend/tests/Unit/Models/SubscriptionModelTest.php
    - backend/tests/Unit/Models/GenerationModelTest.php
    - backend/tests/Unit/Services/RevenueCatServiceTest.php
    - backend/tests/Unit/Services/FileServiceTest.php
    - backend/tests/Unit/Middleware/EnsureUserIsEntitledTest.php
    - backend/tests/Unit/Middleware/EnsureUserIsNotBannedTest.php
    - backend/tests/Unit/Events/GenerationEventsTest.php
  modified:
    - backend/app/Fakes/RevenueCatFake.php
    - backend/app/Services/RevenueCatService.php
decisions:
  - RevenueCatFake now uses a stateful closure capturing $this instead of captured-by-value variables, so chained config calls (shouldFail, withSubscriber) apply without re-registering Http::fake
  - Entitlement tests use config('revenuecat.entitlements.premium') to resolve the entitlement ID dynamically — env-agnostic, works across .env.testing variants
  - RevenueCatService::getSubscriber wrapped in try-catch with retry(throw:false) to return null on API failure instead of throwing RequestException
metrics:
  duration: ~35 minutes
  completed: 2026-04-04
  tasks: 2
  files: 10
---

# Phase 11 Plan 03: Backend Unit Tests Summary

65 PHPUnit unit tests covering models, services, middleware, and events — all passing with no external API or storage calls.

## Tasks Completed

| # | Task | Commit | Files |
|---|------|--------|-------|
| 1 | Model unit tests (User, Subscription, Generation) | 28bebb1 | 3 test files |
| 2 | Service, middleware, and event unit tests | ef3602c | 5 test files + 2 bug fixes |

## What Was Built

### Task 1: Model Unit Tests (36 tests)

**UserModelTest** (20 tests): password/remember_token hidden, email_verified_at/banned_at carbon casts, is_superadmin boolean cast, fillable fields, is_subscribed accessor (active/false/override grant/revoke), plan accessor, trial_ends_at accessor, hasEntitlement (true/false), is_banned accessor, has_pending_email accessor.

**SubscriptionModelTest** (11 tests): isActive() for active/billing_retry/grace_period/expired, isTrial() for trial/normal, hasEntitlement() present/absent, entitlement_ids cast, expires_at/purchased_at datetime casts.

**GenerationModelTest** (5 tests): default pending status, processing/completed/failed factory states, belongs_to user.

### Task 2: Service, Middleware, and Event Unit Tests (28 tests + 1 ExampleTest)

**RevenueCatServiceTest** (7 tests): getSubscriber success/failure, verifyAndSyncSubscription with active/expired/empty/billing_retry/grace_period RC data, no-op when no revenuecat_id.

**FileServiceTest** (4 tests): upload creates DB record + stores on fake disk, user subdirectory path, signedUrl returns string URL, deleteAllForUser removes from disk and DB.

**EnsureUserIsEntitledTest** (7 tests): subscribed passes, unsubscribed gets 403 with redirect, grant override passes, revoke override blocks, unauthenticated 401, grace period passes, trial passes.

**EnsureUserIsNotBannedTest** (4 tests): active user passes, banned user gets 403 with account_banned, banned user's token revoked, unauthenticated passes through.

**GenerationEventsTest** (6 tests): GenerationStarted/Completed/Failed each test broadcastOn() returns correct PrivateChannel(user.{id}) and broadcastWith() has correct payload keys.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] RevenueCatFake::shouldFail/withSubscriber had no effect after setUp()**
- **Found during:** Task 2
- **Issue:** Http::fake() does not replace previously registered fakes in Laravel — calling register() a second time via shouldFail() or withSubscriber() had no effect. The closure captured values by-value at register() time, so mutations had no effect.
- **Fix:** Changed RevenueCatFake to register once in setUp() with a closure capturing $this (by reference). Made subscribers/shouldFail properties public. Removed redundant register() calls from shouldFail() and withSubscriber().
- **Files modified:** backend/app/Fakes/RevenueCatFake.php
- **Commit:** ef3602c

**2. [Rule 1 - Bug] RevenueCatService::getSubscriber threw RequestException instead of returning null**
- **Found during:** Task 2 — test_get_subscriber_returns_null_on_api_failure
- **Issue:** Service used retry() which by default throws after exhausting retries. The $response->failed() check was dead code on the error path.
- **Fix:** Added try-catch around the HTTP call and set retry(throw: false) so the response is returned (not thrown) for non-retry-eligible errors. The existing $response->failed() check now handles 4xx/non-retried errors; the catch handles retried 5xx exhaustion.
- **Files modified:** backend/app/Services/RevenueCatService.php
- **Commit:** ef3602c

**3. [Rule 1 - Bug] Entitlement tests were env-specific**
- **Found during:** Task 2 — test configuration variance between worktree (.env.testing had RC_ENTITLEMENT_PREMIUM=pro) and main repo (.env.testing had RC_ENTITLEMENT_PREMIUM=premium)
- **Fix:** All entitlement tests now resolve the ID dynamically via config('revenuecat.entitlements.premium') rather than hardcoding 'pro' or 'premium'. Tests are now env-agnostic.
- **Files modified:** backend/tests/Unit/Middleware/EnsureUserIsEntitledTest.php, backend/tests/Unit/Models/UserModelTest.php
- **Commit:** ef3602c

## Known Stubs

None — all tests cover real production code paths with real assertions.

## Self-Check: PASSED
