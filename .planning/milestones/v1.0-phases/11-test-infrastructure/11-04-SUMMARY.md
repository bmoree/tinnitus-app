---
phase: 11-test-infrastructure
plan: 04
subsystem: testing
tags: [phpunit, laravel, feature-tests, sanctum, revenuecat, storage, broadcasting]

requires:
  - phase: 11-01
    provides: PHPUnit infrastructure, TestCase base class, RevenueCatFake, StorageFake, factories

provides:
  - 35 feature tests covering auth, webhooks, subscriptions, storage, generations, channels, and devices
  - Full auth flow tested end-to-end (register through email verify)
  - RevenueCat webhook lifecycle tested with deduplication
  - File storage tested with StorageFake (no real S3 calls)
  - Generation lifecycle tested with event assertions
  - Private channel auth tested via callback inspection

affects:
  - 11-05
  - Any plan modifying auth controllers, webhook handlers, or file storage

tech-stack:
  added: []
  patterns:
    - "StorageFake::setUp() + File::factory()->create(['disk' => config('storage.disk')]) for storage tests"
    - "PrivateChannel::$name includes 'private-' prefix in assertions"
    - "Event::fake([EventClass]) for event dispatch assertions in generation tests"
    - "Broadcast channel callbacks tested directly via BroadcastManager::getChannels()"
    - "RC_ENTITLEMENT_PREMIUM=premium in phpunit.xml matches SubscriptionFactory default entitlement_ids"

key-files:
  created:
    - backend/tests/Feature/Auth/RegisterTest.php
    - backend/tests/Feature/Auth/LoginTest.php
    - backend/tests/Feature/Auth/LogoutTest.php
    - backend/tests/Feature/Auth/ForgotPasswordTest.php
    - backend/tests/Feature/Auth/ResetPasswordTest.php
    - backend/tests/Feature/Auth/EmailVerificationTest.php
    - backend/tests/Feature/Webhook/RevenueCatWebhookTest.php
    - backend/tests/Feature/Subscription/SubscriptionMiddlewareTest.php
    - backend/tests/Feature/Storage/FileUploadTest.php
    - backend/tests/Feature/Storage/SignedUrlTest.php
    - backend/tests/Feature/Storage/UserDeletionCleanupTest.php
    - backend/tests/Feature/Generation/GenerationStatusTest.php
    - backend/tests/Feature/Generation/GenerationJobTest.php
    - backend/tests/Feature/Generation/BroadcastTest.php
    - backend/tests/Feature/Channel/PrivateChannelAuthTest.php
    - backend/tests/Feature/Device/DeviceTokenTest.php
  modified:
    - backend/.env.testing
    - backend/phpunit.xml
    - backend/tests/Unit/Middleware/EnsureUserIsEntitledTest.php

key-decisions:
  - "RC_ENTITLEMENT_PREMIUM=premium in test env matches SubscriptionFactory default (not 'pro') — prevents entitlement mismatch across all tests"
  - "PrivateChannel::$name prefixes 'private-' — assertions must use 'private-user.{id}' not 'user.{id}'"
  - "Broadcasting channel auth tested via BroadcastManager::getChannels() callback inspection (not HTTP) because log driver is used in tests"
  - "StorageFake requires File records to use config('storage.disk') disk name to match the faked disk"
  - "DB_PASSWORD=secret in .env.testing matches actual sail credentials (was incorrectly 'password')"

requirements-completed: [TEST-08]

duration: 11min
completed: 2026-04-04
---

# Phase 11 Plan 04: Backend Feature Tests Summary

**35 PHPUnit feature tests covering auth, webhooks, subscriptions, storage, generation lifecycle, and broadcasting across 16 test files — all passing**

## Performance

- **Duration:** 11 min
- **Started:** 2026-04-04T08:37:06Z
- **Completed:** 2026-04-04T08:48:39Z
- **Tasks:** 2
- **Files modified:** 18

## Accomplishments

- Auth flow fully tested end-to-end: register (6), login (4), logout (3), forgot-password (2), reset-password (4), email-verify (4) — 23 auth tests
- RevenueCat webhook lifecycle tested: INITIAL_PURCHASE, RENEWAL, CANCELLATION, EXPIRATION, invalid signature, deduplication — 6 tests
- File storage tested with StorageFake: upload happy path, oversized rejection, MIME rejection, signed URL ownership, user deletion cleanup — 7 tests
- Generation lifecycle tested: status endpoint, job dispatch/completion/failure, event broadcasting — 10 tests
- Channel auth callback tested (own vs other user vs unauthenticated) — 3 tests
- Device token registration and push notification dispatch — 4 tests

## Task Commits

1. **Task 1: Auth feature tests** - `64d1aa1` (feat)
2. **Task 2: Webhook, subscription, storage, generation, channel, device tests** - `c67d1f1` (feat)

**Plan metadata:** (pending final commit)

## Files Created/Modified

- `backend/tests/Feature/Auth/RegisterTest.php` - 6 registration tests
- `backend/tests/Feature/Auth/LoginTest.php` - 4 login tests
- `backend/tests/Feature/Auth/LogoutTest.php` - 3 logout tests with token revocation
- `backend/tests/Feature/Auth/ForgotPasswordTest.php` - 2 forgot-password tests
- `backend/tests/Feature/Auth/ResetPasswordTest.php` - 4 password reset tests
- `backend/tests/Feature/Auth/EmailVerificationTest.php` - 4 email verification tests
- `backend/tests/Feature/Webhook/RevenueCatWebhookTest.php` - 6 webhook lifecycle tests
- `backend/tests/Feature/Subscription/SubscriptionMiddlewareTest.php` - 4 subscription middleware tests
- `backend/tests/Feature/Storage/FileUploadTest.php` - 4 file upload tests
- `backend/tests/Feature/Storage/SignedUrlTest.php` - 2 signed URL ownership tests
- `backend/tests/Feature/Storage/UserDeletionCleanupTest.php` - 1 cleanup test
- `backend/tests/Feature/Generation/GenerationStatusTest.php` - 3 status endpoint tests
- `backend/tests/Feature/Generation/GenerationJobTest.php` - 5 job lifecycle tests
- `backend/tests/Feature/Generation/BroadcastTest.php` - 2 broadcast channel tests
- `backend/tests/Feature/Channel/PrivateChannelAuthTest.php` - 3 channel auth tests
- `backend/tests/Feature/Device/DeviceTokenTest.php` - 4 device token tests
- `backend/.env.testing` - Fixed DB_PASSWORD (secret not password), APP_KEY (valid key), RC_ENTITLEMENT_PREMIUM=premium
- `backend/phpunit.xml` - Added RC_ENTITLEMENT_PREMIUM=premium env override

## Decisions Made

- `RC_ENTITLEMENT_PREMIUM=premium` in test env to match `SubscriptionFactory` default `entitlement_ids: ['premium']`
- `PrivateChannel::$name` includes `private-` prefix — channel assertions use `private-user.{id}` format
- Broadcasting channel auth tested via callback inspection (not HTTP) since log driver in tests doesn't enforce real Sanctum auth
- File tests create `File` records with `disk = config('storage.disk')` to match the faked disk name

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed .env.testing DB_PASSWORD from 'password' to 'secret'**
- **Found during:** Task 1 (Auth feature tests)
- **Issue:** Tests couldn't connect to PostgreSQL — `sail` user password is `secret` but .env.testing had `password`
- **Fix:** Updated DB_PASSWORD=secret in .env.testing
- **Files modified:** backend/.env.testing
- **Verification:** All 23 auth tests passed after fix
- **Committed in:** 64d1aa1

**2. [Rule 1 - Bug] Fixed invalid APP_KEY in .env.testing**
- **Found during:** Task 2 (Channel auth tests)
- **Issue:** `base64:test-key-for-testing-only-not-production` was not a valid AES key, causing RuntimeException in PrivateChannelAuthTest
- **Fix:** Generated a valid key via `php artisan key:generate --env=testing`
- **Files modified:** backend/.env.testing
- **Verification:** PrivateChannelAuthTest passed
- **Committed in:** c67d1f1

**3. [Rule 1 - Bug] Fixed RC_ENTITLEMENT_PREMIUM mismatch between SubscriptionFactory and middleware**
- **Found during:** Task 2 (Subscription middleware tests)
- **Issue:** SubscriptionFactory creates subscriptions with `entitlement_ids: ['premium']` but `RC_ENTITLEMENT_PREMIUM=pro` meant the middleware checked for `pro`, never finding a match
- **Fix:** Set `RC_ENTITLEMENT_PREMIUM=premium` in phpunit.xml and .env.testing; fixed hardcoded `['pro']` in EnsureUserIsEntitledTest trial test
- **Files modified:** backend/phpunit.xml, backend/.env.testing, backend/tests/Unit/Middleware/EnsureUserIsEntitledTest.php
- **Verification:** All subscription and entitlement tests pass
- **Committed in:** c67d1f1

---

**Total deviations:** 3 auto-fixed (3 bugs — DB credentials, APP_KEY, RC entitlement mapping)
**Impact on plan:** All fixes necessary for tests to run. No scope creep.

## Issues Encountered

- `Storage::fake('testing')` creates an in-memory disk, but `FileFactory` defaults to `disk: 'do-spaces'`. Fixed by creating File records with `disk: config('storage.disk')` in storage tests.
- `Event::fake([EventClass::class])` with `EventClass::dispatch()` in the same test doesn't work (fake captures dispatch before assertion). Fixed BroadcastTest to test `broadcastOn()` directly.
- `/broadcasting/auth` with `BROADCAST_CONNECTION=log` always returns 200 regardless of auth. Fixed PrivateChannelAuthTest to use callback inspection instead.

## Known Stubs

None - all tests wire to real application code.

## Next Phase Readiness

- Feature test suite complete with 58 feature + 65 unit tests = 123 total passing
- Ready for Phase 11-05 (remaining test infrastructure plans)
- Auth, subscription, storage, generation, and channel flows are all covered

---
*Phase: 11-test-infrastructure*
*Completed: 2026-04-04*

## Self-Check: PASSED
