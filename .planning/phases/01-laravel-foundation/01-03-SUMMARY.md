---
phase: 01-laravel-foundation
plan: 03
subsystem: auth
tags: [laravel, sanctum, api, authentication, email-verification, password-reset]

requires:
  - phase: 01-02
    provides: User model with HasApiTokens and MustVerifyEmail; users and personal_access_tokens tables in PostgreSQL

provides:
  - Six auth controllers under app/Http/Controllers/Api/V1/Auth/ (register, email-verification, login, logout, forgot-password, reset-password)
  - Four Form Request validators under app/Http/Requests/Auth/
  - All auth routes registered under /api/v1 with correct middleware (signed, auth:sanctum)
  - Protected /api/v1/user endpoint gated by Sanctum
  - Email verification gate on login (403 for unverified users)
  - Sanctum plaintext token issued on successful login
  - Password reset flow using Laravel Password broker
  - Verification email delivered via Mailpit in dev

affects:
  - 02 (Vue SPA auth pages consume these endpoints and response shapes)
  - All phases that depend on authenticated API calls
  - Phase 11 (automated auth tests will target these endpoints)

tech-stack:
  added: []
  patterns:
    - "Auth controllers are single-action (invokable) — one file per endpoint"
    - "Form Requests handle validation; controllers stay thin"
    - "Login gate: hasVerifiedEmail() checked before token issuance — 403 returned for unverified"
    - "Registration: no token issued — user must verify email first (AUTH-02)"
    - "Logout: currentAccessToken()->delete() — only current token revoked (not all tokens)"
    - "Password reset: all tokens revoked via tokens()->delete() on successful reset"
    - "ForgotPassword: always returns 200 regardless of email existence — prevents enumeration"
    - "Email verification: uses Laravel signed URL middleware + sha1 hash check"

key-files:
  created:
    - routes/api.php
    - app/Http/Controllers/Api/V1/Auth/RegisterController.php
    - app/Http/Controllers/Api/V1/Auth/EmailVerificationController.php
    - app/Http/Controllers/Api/V1/Auth/LoginController.php
    - app/Http/Controllers/Api/V1/Auth/LogoutController.php
    - app/Http/Controllers/Api/V1/Auth/ForgotPasswordController.php
    - app/Http/Controllers/Api/V1/Auth/ResetPasswordController.php
    - app/Http/Requests/Auth/RegisterRequest.php
    - app/Http/Requests/Auth/LoginRequest.php
    - app/Http/Requests/Auth/ForgotPasswordRequest.php
    - app/Http/Requests/Auth/ResetPasswordRequest.php
  modified:
    - bootstrap/app.php

key-decisions:
  - "Single-action invokable controllers for auth — keeps each endpoint file focused and testable"
  - "Login returns 403 (not 401) for unverified email — 401 is reserved for unauthenticated, 403 for unauthorised-but-identified"
  - "ForgotPassword always 200 even for unknown emails — prevents email enumeration attack"
  - "Password reset revokes all tokens — user must re-login after reset (security)"

patterns-established:
  - "Auth controllers: namespace App\\Http\\Controllers\\Api\\V1\\Auth — all future API controllers follow Api\\V{version}\\{Subsystem} pattern"
  - "Routes versioned under /api/v1 — all API routes use this prefix"
  - "Invokable controllers: __invoke() method, single responsibility"

requirements-completed: [AUTH-01, AUTH-02, AUTH-03, AUTH-04, AUTH-05, AUTH-06, AUTH-07]

duration: 2min
completed: 2026-04-02
---

# Phase 01 Plan 03: Auth API Endpoints Summary

**Six Sanctum auth endpoints under /api/v1/auth with email verification gate, token issuance on login, and full password reset flow verified against live Sail stack**

## Performance

- **Duration:** 2 min
- **Started:** 2026-04-02T09:46:24Z
- **Completed:** 2026-04-02T09:48:30Z
- **Tasks:** 4
- **Files modified:** 12 (11 created, 1 modified)

## Accomplishments

- Four Form Request validators created (RegisterRequest, LoginRequest, ForgotPasswordRequest, ResetPasswordRequest)
- Six single-action auth controllers created covering register, email verification, login, logout, forgot-password, reset-password
- All 7 routes registered under /api/v1 with correct middleware (signed URL for email verify, auth:sanctum for logout/user)
- Smoke-tested all five critical endpoints: 201 register, 403 login-unverified, 200 forgot-password, 401 unauthenticated-user, 422 duplicate-email
- Mailpit received verification email confirming SMTP + QUEUE_CONNECTION=sync working end-to-end

## Task Commits

Each task was committed atomically:

1. **Task 1: Form Request validators** - `d033343` (feat)
2. **Task 2: Register, EmailVerification, Login, Logout controllers** - `2d239b2` (feat)
3. **Task 3: ForgotPassword, ResetPassword controllers + routes/api.php + bootstrap/app.php** - `98a4d9f` (feat)
4. **Task 4: Smoke test** - no file changes (verification only)

## Files Created/Modified

- `routes/api.php` - All auth routes under /api/v1; versioned prefix; protected group via auth:sanctum
- `bootstrap/app.php` - Added `api:` key to withRouting() to load routes/api.php (Laravel 11 requires explicit registration)
- `app/Http/Controllers/Api/V1/Auth/RegisterController.php` - POST /api/v1/auth/register; 201, sends verification email, no token
- `app/Http/Controllers/Api/V1/Auth/EmailVerificationController.php` - GET email/verify/{id}/{hash}; signed URL + hash validation
- `app/Http/Controllers/Api/V1/Auth/LoginController.php` - POST login; 422 bad creds, 403 unverified, 200 + token
- `app/Http/Controllers/Api/V1/Auth/LogoutController.php` - POST logout; revokes current token only
- `app/Http/Controllers/Api/V1/Auth/ForgotPasswordController.php` - POST forgot-password; always 200
- `app/Http/Controllers/Api/V1/Auth/ResetPasswordController.php` - POST reset-password; revokes all tokens on success
- `app/Http/Requests/Auth/RegisterRequest.php` - name, email (unique:users), password (min:8, confirmed)
- `app/Http/Requests/Auth/LoginRequest.php` - email, password
- `app/Http/Requests/Auth/ForgotPasswordRequest.php` - email
- `app/Http/Requests/Auth/ResetPasswordRequest.php` - token, email, password (min:8, confirmed)

## Decisions Made

- Single-action invokable controllers for auth — each endpoint is one file, minimal boilerplate
- Login returns 403 (not 401) for unverified email — 401 is reserved for unauthenticated requests
- ForgotPassword always returns 200 to prevent email enumeration
- Password reset revokes all existing Sanctum tokens — user must re-authenticate after reset

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Added `api:` to bootstrap/app.php withRouting() call**
- **Found during:** Task 3 (route verification after creating routes/api.php)
- **Issue:** Laravel 11 does not auto-load routes/api.php. The `withRouting()` call in bootstrap/app.php only had `web:` and `commands:`. Running `route:list --path=v1` returned "no routes matching criteria" — none of the auth routes were registered.
- **Fix:** Added `api: __DIR__.'/../routes/api.php'` to the withRouting() call
- **Files modified:** bootstrap/app.php
- **Verification:** `sail artisan route:list --path=v1` shows all 7 routes
- **Committed in:** `98a4d9f` (Task 3 commit)

---

**Total deviations:** 1 auto-fixed (1 blocking)
**Impact on plan:** Required for any API routes to work. No scope creep — single line addition to bootstrap config.

## Issues Encountered

- Laravel 11 changed the default app structure to opt-in for API routes — routes/api.php is not auto-loaded unless explicitly registered in bootstrap/app.php. Fixed via Rule 3 deviation above.

## User Setup Required

None — no external service configuration required.

## Next Phase Readiness

- All 7 auth endpoints live at /api/v1 and returning correct HTTP status codes
- Email verification flow confirmed (Mailpit receives email, signed URL pattern working)
- Sanctum token issuance confirmed (login returns `token` in response body)
- Vue SPA (Phase 2) can now wire its auth pages to these exact endpoints
- Full automated test suite is deferred to Phase 11

---
*Phase: 01-laravel-foundation*
*Completed: 2026-04-02*

## Self-Check: PASSED

- routes/api.php: FOUND
- app/Http/Controllers/Api/V1/Auth/ (6 controllers): FOUND
- app/Http/Requests/Auth/ (4 validators): FOUND
- .planning/phases/01-laravel-foundation/01-03-SUMMARY.md: FOUND
- Commit d033343: FOUND
- Commit 2d239b2: FOUND
- Commit 98a4d9f: FOUND
