---
phase: 03-account-settings
plan: "01"
subsystem: backend-api
tags: [account-settings, profile, password, email-verification, delete-account]
dependency_graph:
  requires: [01-laravel-foundation, 02-vue-spa-shell]
  provides: [account-settings-api]
  affects: [User model, routes/api.php]
tech_stack:
  added: []
  patterns: [single-action invokable controllers, form requests, anonymous notifiable, signed URLs]
key_files:
  created:
    - backend/database/migrations/2026_04_02_100000_add_pending_email_to_users_table.php
    - backend/app/Http/Requests/Api/V1/Account/UpdateProfileRequest.php
    - backend/app/Http/Requests/Api/V1/Account/ChangePasswordRequest.php
    - backend/app/Http/Requests/Api/V1/Account/DeleteAccountRequest.php
    - backend/app/Notifications/VerifyPendingEmailNotification.php
    - backend/app/Http/Controllers/Api/V1/Account/UpdateProfileController.php
    - backend/app/Http/Controllers/Api/V1/Account/ChangePasswordController.php
    - backend/app/Http/Controllers/Api/V1/Account/ResendPendingEmailVerificationController.php
    - backend/app/Http/Controllers/Api/V1/Account/CancelPendingEmailController.php
    - backend/app/Http/Controllers/Api/V1/Account/VerifyPendingEmailController.php
    - backend/app/Http/Controllers/Api/V1/Account/DeleteAccountController.php
  modified:
    - backend/app/Models/User.php
    - backend/routes/api.php
decisions:
  - "pending_email uniqueness checks both users.email and users.pending_email to prevent conflicts"
  - "Anonymous notifiable (Notification::route) used to send verification to pending_email, not current email"
  - "VerifyPendingEmailNotification accepts User in constructor for URL generation context"
  - "DELETE /api/v1/user revokes current token then deletes user; cascade handles personal_access_tokens"
  - "pending-email.verify route lives outside auth:sanctum group — it is clicked from email browser context"
metrics:
  duration_seconds: 160
  completed_date: "2026-04-02"
  tasks_completed: 4
  files_changed: 13
---

# Phase 03 Plan 01: Account Settings Backend API Summary

Account settings backend API with pending email verification flow, password change, and account deletion using single-action controllers, form requests, and anonymous notifiable for sending to pending email address.

## What Was Built

Six API endpoints for account settings:

- `PATCH /api/v1/user/profile` — Update name; email changes set `pending_email` and send signed verification link
- `PATCH /api/v1/user/password` — Change password with `current_password` validation
- `POST /api/v1/user/email/resend-verification` — Resend verification to `pending_email`
- `DELETE /api/v1/user/email/pending` — Cancel pending email change
- `GET /api/v1/user/email/verify/{id}/{hash}` — Verify pending email (signed URL, outside auth group)
- `DELETE /api/v1/user` — Delete account with password confirmation (204)

`pending_email` column added to `users` table with `has_pending_email` computed accessor on the User model.

## Tasks Completed

| # | Task | Commit |
|---|------|--------|
| 1 | Add pending_email migration and update User model | 1c6dd68 |
| 2 | Create form request classes | a3635f9 |
| 3 | Create VerifyPendingEmailNotification | 54fda54 |
| 4 | Create account API controllers and routes | db62dcf |

## Deviations from Plan

None — plan executed exactly as written.

## Known Stubs

None — all endpoints are fully wired with real logic.

## Self-Check: PASSED

- [x] `backend/database/migrations/2026_04_02_100000_add_pending_email_to_users_table.php` — FOUND
- [x] `backend/app/Models/User.php` contains `pending_email` in `$fillable` and `getHasPendingEmailAttribute` — FOUND
- [x] `backend/app/Http/Requests/Api/V1/Account/UpdateProfileRequest.php` — FOUND
- [x] `backend/app/Http/Requests/Api/V1/Account/ChangePasswordRequest.php` — FOUND
- [x] `backend/app/Http/Requests/Api/V1/Account/DeleteAccountRequest.php` — FOUND
- [x] `backend/app/Notifications/VerifyPendingEmailNotification.php` — FOUND
- [x] `backend/app/Http/Controllers/Api/V1/Account/` — all 6 controllers FOUND
- [x] `backend/routes/api.php` contains all 6 new routes — FOUND
- [x] Commits 1c6dd68, a3635f9, 54fda54, db62dcf — all FOUND
