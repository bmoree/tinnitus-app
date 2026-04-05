---
phase: 15-test-quality-and-coverage
plan: 01
subsystem: testing
tags: [phpunit, factories, feature-tests, account, email-verification]

# Dependency graph
requires:
  - phase: 03-account-settings
    provides: UpdateProfile, ChangePassword, PendingEmail controllers and routes
  - phase: 14-correctness-fixes
    provides: ResendEmailVerificationController with anti-enumeration pattern
provides:
  - Feature tests for 6 previously untested controllers
  - DeviceTokenFactory and WebhookEventFactory with HasFactory on models
  - Eliminated no-op ExampleTest files from test suite
affects: [15-02, 15-03]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - PHPUnit feature tests using withToken for Sanctum auth
    - Notification::fake() + assertSentOnDemand for on-demand mail notifications
    - URL::temporarySignedRoute for testing signed-URL-gated controllers

key-files:
  created:
    - backend/tests/Feature/Account/UpdateProfileTest.php
    - backend/tests/Feature/Account/ChangePasswordTest.php
    - backend/tests/Feature/Account/PendingEmailTest.php
    - backend/tests/Feature/Auth/ResendEmailVerificationTest.php
    - backend/database/factories/DeviceTokenFactory.php
    - backend/database/factories/WebhookEventFactory.php
  modified:
    - backend/app/Models/DeviceToken.php
    - backend/app/Models/WebhookEvent.php
  deleted:
    - backend/tests/Unit/ExampleTest.php
    - backend/tests/Feature/ExampleTest.php

key-decisions:
  - "Notification::assertSentOnDemand used for on-demand notifications (not assertSentTo) — controller sends to anonymous notifiable, not a model"
  - "VerifyPendingEmailController test uses get() not getJson() for the redirect response — JSON header changes assertRedirect behavior"

patterns-established:
  - "Account tests live in tests/Feature/Account/ namespace mirroring controller namespace"
  - "URL::temporarySignedRoute for constructing signed URL test fixtures without running artisan"

requirements-completed: [TC-01, TC-03, TC-07, TC-10]

# Metrics
duration: 15min
completed: 2026-04-04
---

# Phase 15 Plan 01: Delete ExampleTests, Add Factories, Write Controller Tests Summary

**Eliminated 2 no-op ExampleTest files and added 18 PHPUnit feature tests covering 6 previously untested account/auth controllers, plus DeviceToken and WebhookEvent factories**

## Performance

- **Duration:** 15 min
- **Started:** 2026-04-04T13:35:00Z
- **Completed:** 2026-04-04T13:50:00Z
- **Tasks:** 2
- **Files modified:** 10

## Accomplishments

- Deleted `ExampleTest.php` from both Unit and Feature suites — no more `assertTrue(true)` no-ops
- Added `HasFactory` trait to `DeviceToken` and `WebhookEvent` models with proper factories
- Created 18 feature tests covering UpdateProfile, ChangePassword, ResendPendingEmailVerification, CancelPendingEmail, VerifyPendingEmail, and ResendEmailVerification controllers

## Task Commits

1. **Task 1: Delete fake tests and create missing factories** - `5ef8e9b` (chore)
2. **Task 2: Feature tests for 6 untested controllers** - `96d7090` (test)

## Files Created/Modified

- `backend/tests/Feature/Account/UpdateProfileTest.php` - 5 tests: name update, email change initiation, duplicate email rejection, pending email conflict, 401
- `backend/tests/Feature/Account/ChangePasswordTest.php` - 4 tests: password change, missing current password, wrong current password, 401
- `backend/tests/Feature/Account/PendingEmailTest.php` - 7 tests: resend verification, resend without pending, cancel pending, cancel without pending, verify via signed URL, invalid hash, no pending email
- `backend/tests/Feature/Auth/ResendEmailVerificationTest.php` - 5 tests: unauthenticated unverified, unknown email anti-enumeration, verified anti-enumeration, authenticated unverified, authenticated verified
- `backend/database/factories/DeviceTokenFactory.php` - Factory for DeviceToken (user_id, token, platform)
- `backend/database/factories/WebhookEventFactory.php` - Factory for WebhookEvent with `processed()` state
- `backend/app/Models/DeviceToken.php` - Added HasFactory trait
- `backend/app/Models/WebhookEvent.php` - Added HasFactory trait
- `backend/tests/Unit/ExampleTest.php` - Deleted (was assertTrue(true) no-op)
- `backend/tests/Feature/ExampleTest.php` - Deleted (was welcome page test irrelevant to SaaS API)

## Decisions Made

- `Notification::assertSentOnDemand` used for pending email notifications — controller routes to an anonymous notifiable via `Notification::route()`, not a model instance, so `assertSentTo` would fail
- `get()` (not `getJson()`) used in `test_pending_email_verified_via_signed_url` — the controller returns a redirect; assertRedirect requires a non-JSON response
- `URL::temporarySignedRoute` used to construct test signed URLs, matching the pattern established in `EmailVerificationTest`

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- All 6 previously untested controllers now have feature test coverage
- DeviceToken and WebhookEvent can be used in factory-based tests
- Ready for 15-02 (webhook integration tests) and 15-03 (test quality fixes)

---
*Phase: 15-test-quality-and-coverage*
*Completed: 2026-04-04*
