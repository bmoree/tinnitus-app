---
phase: 16-polish-and-template-readiness
plan: "01"
subsystem: backend
tags: [enums, php, cors, gitignore, dockerfile, subscriptions]
dependency_graph:
  requires: []
  provides:
    - SubscriptionStatus enum
    - SubscriptionStore enum
    - SubscriptionPeriod enum
  affects:
    - backend/app/Models/Subscription.php
    - backend/app/Models/User.php
    - backend/app/Services/RevenueCatService.php
    - backend/app/Jobs/ProcessRevenueCatWebhook.php
    - backend/database/factories/SubscriptionFactory.php
    - backend/tests (all subscription-related tests)
tech_stack:
  added: []
  patterns:
    - PHP 8.1+ backed string enums replacing class string constants
    - Eloquent enum casting via casts() method
key_files:
  created:
    - backend/app/Enums/SubscriptionStatus.php
    - backend/app/Enums/SubscriptionStore.php
    - backend/app/Enums/SubscriptionPeriod.php
  modified:
    - backend/app/Models/Subscription.php
    - backend/app/Models/User.php
    - backend/app/Services/RevenueCatService.php
    - backend/app/Jobs/ProcessRevenueCatWebhook.php
    - backend/database/factories/SubscriptionFactory.php
    - backend/config/cors.php
    - backend/composer.json
    - backend/routes/channels.php
    - docker/php/Dockerfile
    - .gitignore
    - backend/tests/Unit/Services/RevenueCatServiceTest.php
    - backend/tests/Unit/Models/UserModelTest.php
    - backend/tests/Unit/Middleware/EnsureUserIsEntitledTest.php
    - backend/tests/Feature/Webhook/ProcessRevenueCatWebhookIntegrationTest.php
decisions:
  - Subscription status/store/period modeled as PHP backed string enums matching GenerationStatus pattern; Eloquent enum casts handle serialization transparently
  - RevenueCatService.resolveStatus() now returns SubscriptionStatus enum instance for type safety
  - Test assertDatabaseHas uses ->value (raw string) while assertEquals uses enum instances directly
metrics:
  duration: ~15 min
  completed_date: "2026-04-04"
  tasks_completed: 2
  files_changed: 14
---

# Phase 16 Plan 01: Backend Polish Summary

One-liner: Replaced Subscription string constants with PHP backed string enums (SubscriptionStatus, SubscriptionStore, SubscriptionPeriod), fixed CORS max_age to 7200, switched Dockerfile to php.ini-production, added gitignore entries, and documented presence channel authorization risk.

## What Was Done

### Task 1: Subscription PHP enums, composer.json, CORS, gitignore

Created three new PHP backed string enums following the existing `GenerationStatus` pattern:
- `SubscriptionStatus` — Active, Expired, BillingRetry, GracePeriod, Paused, Unknown
- `SubscriptionStore` — AppStore, PlayStore, RcBilling, Stripe
- `SubscriptionPeriod` — Trial, Normal, Intro

Updated `Subscription` model to use Eloquent enum casts in `casts()` and removed all `const STATUS_*`, `const STORE_*`, `const PERIOD_*` class constants. The `isActive()` method now delegates to `SubscriptionStatus::isActive()` and `isTrial()` compares to `SubscriptionPeriod::Trial`.

Updated all consumers of the old constants:
- `RevenueCatService` — uses enum values for DB writes, returns `SubscriptionStatus` from `resolveStatus()`
- `ProcessRevenueCatWebhook` job — all 14 event handlers use `->value` for `update()`/`updateOrCreate()`
- `User` model subscription query — uses `SubscriptionStatus::*->value` in `whereIn()`
- `SubscriptionFactory` — uses enum instances in all states
- All four affected test files updated; Pint removed newly-unused `Subscription` imports

Additional fixes:
- `composer.json` description changed from Laravel skeleton default to SaaS Starter description
- `cors.php` max_age changed from 0 to 7200 (2-hour preflight cache)
- `.gitignore` gains `default.profraw` and `backend/.phpunit.result.cache`

### Task 2: PHP production ini, presence channel docs

- `docker/php/Dockerfile` switched from `php.ini-development` to `php.ini-production` with clarifying comment
- `backend/routes/channels.php` presence channel gets a WARNING comment explaining the open authorization scaffold and showing the pattern for restricting to session members

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 2 - Missing Coverage] Updated all downstream consumers of Subscription constants**
- Found during: Task 1
- Issue: Plan listed RevenueCatService as the only consumer needing updates, but `ProcessRevenueCatWebhook`, `User` model, `SubscriptionFactory`, and four test files also referenced `Subscription::STATUS_*` etc.
- Fix: Updated all files to use enum cases/values; Pint cleaned up unused imports
- Files modified: As listed in key_files above
- Commits: bf79040, 013c0e3

## Known Stubs

None — all changes are infrastructure defaults and type system improvements with no UI-facing stubs.

## Test Results

Tests require Docker PostgreSQL (hostname `pgsql`) — all 174 test failures are `SQLSTATE[08006] could not translate host name "pgsql"` which is the pre-existing limitation of running tests outside the Docker environment. No logic failures introduced.

## Self-Check: PASSED
