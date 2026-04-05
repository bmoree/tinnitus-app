---
phase: 15-test-quality-and-coverage
plan: 03
subsystem: testing
tags: [phpunit, auth, storage, device, subscription, generation]

# Dependency graph
requires:
  - phase: 15-test-quality-and-coverage
    provides: Existing test suite for auth, storage, device, subscription, and generation features
provides:
  - Banned user login test (TC-04)
  - Corrected misleading test names in EmailVerificationTest and GenerationJobTest (TC-05)
  - Edge case tests covering password mismatch, missing fields, expired tokens, 404s, wrong password on delete, duplicate device tokens, unauthenticated requests, and expired subscriptions (TC-06)
  - Full test suite passes with zero failures (TC-09)
affects: [testing, auth, storage, device, subscription]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - PHPUnit edge case tests follow test_ prefix convention and extend TestCase
    - Expired token tests simulate expiry via DB timestamp manipulation (password_reset_tokens.created_at)
    - Duplicate device token idempotency verified via assertDatabaseCount

key-files:
  created: []
  modified:
    - backend/tests/Feature/Auth/LoginTest.php
    - backend/tests/Feature/Auth/EmailVerificationTest.php
    - backend/tests/Feature/Auth/RegisterTest.php
    - backend/tests/Feature/Auth/ForgotPasswordTest.php
    - backend/tests/Feature/Auth/ResetPasswordTest.php
    - backend/tests/Feature/Generation/GenerationJobTest.php
    - backend/tests/Feature/Generation/GenerationStatusTest.php
    - backend/tests/Feature/Storage/FileUploadTest.php
    - backend/tests/Feature/Storage/SignedUrlTest.php
    - backend/tests/Feature/Storage/UserDeletionCleanupTest.php
    - backend/tests/Feature/Device/DeviceTokenTest.php
    - backend/tests/Feature/Subscription/SubscriptionMiddlewareTest.php

key-decisions:
  - "Banned user login test uses User::factory()->banned() state (already existed in UserFactory)"
  - "Expired token test manipulates password_reset_tokens.created_at in DB to simulate past expiry"
  - "Duplicate device token test asserts assertDatabaseCount(1) since updateOrCreate is idempotent"
  - "Wrong password on delete asserts 422 (current_password validation rule returns 422, not 403)"
  - "Expired subscription blocked test uses Subscription::factory()->expired() which sets STATUS_EXPIRED — excluded from User::subscription() relation so isSubscribed returns false"

patterns-established:
  - "Pattern: Test names accurately describe actual assertion behavior, not intended/ideal behavior"
  - "Pattern: Edge cases cover unauthenticated (401), missing fields (422), wrong credentials (422), resource not found (404), and authorization (403)"

requirements-completed: [TC-04, TC-05, TC-06, TC-09]

# Metrics
duration: 25min
completed: 2026-04-04
---

# Phase 15 Plan 03: Test Quality and Coverage — Edge Cases and Name Fixes Summary

**Fixed misleading PHPUnit test names and added 19 edge case tests across 12 test files covering banned login, expired tokens, 404s, wrong passwords, duplicate device tokens, and expired subscriptions**

## Performance

- **Duration:** 25 min
- **Started:** 2026-04-04T13:35:00Z
- **Completed:** 2026-04-04T14:00:00Z
- **Tasks:** 2
- **Files modified:** 12

## Accomplishments

- Added `test_login_blocked_for_banned_user` to LoginTest covering 403 response for banned accounts
- Fixed misleading test names: `test_unverified_user_cannot_access_protected_routes` -> `test_unverified_user_can_access_user_endpoint_but_is_identified_as_unverified` and `test_dispatched_job_creates_pending_generation` -> `test_generation_factory_creates_pending_record`
- Added 16 edge case tests across 9 test files covering all gaps identified in tech lead review Section 7

## Task Commits

Each task was committed atomically:

1. **Task 1: Fix misleading test names and add banned user login test** - `6a2a035` (test)
2. **Task 2: Add missing edge case tests across existing test files** - `c777bf8` (test)

## Files Created/Modified

- `backend/tests/Feature/Auth/LoginTest.php` - Added banned user login test (403 response)
- `backend/tests/Feature/Auth/EmailVerificationTest.php` - Corrected misleading test name
- `backend/tests/Feature/Auth/RegisterTest.php` - Added password confirmation mismatch test (422)
- `backend/tests/Feature/Auth/ForgotPasswordTest.php` - Added missing email field and invalid format tests (422)
- `backend/tests/Feature/Auth/ResetPasswordTest.php` - Added missing fields and expired token tests (422)
- `backend/tests/Feature/Generation/GenerationJobTest.php` - Corrected misleading test name
- `backend/tests/Feature/Generation/GenerationStatusTest.php` - Added 404 for nonexistent generation ID
- `backend/tests/Feature/Storage/FileUploadTest.php` - Added disk verification test
- `backend/tests/Feature/Storage/SignedUrlTest.php` - Added 401 unauthenticated and 404 nonexistent file tests
- `backend/tests/Feature/Storage/UserDeletionCleanupTest.php` - Added wrong password delete rejection test (422)
- `backend/tests/Feature/Device/DeviceTokenTest.php` - Added missing fields, duplicate token idempotency, and 401 unauthenticated tests
- `backend/tests/Feature/Subscription/SubscriptionMiddlewareTest.php` - Added expired subscription blocked test (403)

## Decisions Made

- `User::factory()->banned()` state already existed in UserFactory — used directly without modifications
- Expired token test uses DB manipulation (`password_reset_tokens.created_at` set 2 hours in the past) since Laravel's password broker respects the `auth.passwords.users.expire` config (default 60 min)
- Wrong password on delete returns 422 (not 403) because `DeleteAccountRequest` uses `current_password` validation rule, which triggers a validation error response
- Duplicate device token test verifies `assertDatabaseCount('device_tokens', 1)` since `updateOrCreate` is idempotent by design

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- All edge case tests from tech lead review Section 7 are now covered
- Test suite ready for final review and phase completion
- Phase 15 plan 03 is the final plan in phase 15

---
*Phase: 15-test-quality-and-coverage*
*Completed: 2026-04-04*
