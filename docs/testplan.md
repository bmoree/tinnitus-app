# SaaS Starter — Testing Plan

**Version:** 0.2 | **Status:** Draft | **Date:** March 2026

---

## Testing philosophy

Every starter feature has coverage at every applicable level before it is considered done. When a product developer clones this template, they inherit a working test suite as a baseline — not an empty `tests/` folder. Tests are written spec-first where possible to drive implementation.

---

## Tools

| Level | Tool | Rationale |
|---|---|---|
| Unit (PHP) | PHPUnit via Laravel | Built in, zero setup |
| Integration (PHP) | PHPUnit Feature tests | Request/response, DB, jobs, events |
| Acceptance (PHP) | Pest with readable syntax | Spec-like, human-readable |
| Unit (Vue) | Vitest | Vite-native, fast |
| Component (Vue) | Vitest + Vue Test Utils | Isolated component behaviour |
| E2E (web) | Playwright | Cross-browser, reliable, modern |
| E2E (mobile) | Playwright + Capacitor | Web layer; native gestures manual |

---

## Test infrastructure included in starter

- `phpunit.xml`: separate `unit` and `feature` suites
- `RefreshDatabase` on all feature tests
- Factories: `UserFactory` with states `subscribed`, `unsubscribed`, `on_trial`, `expired`
- `GenerationFactory` with states `pending`, `processing`, `completed`, `failed`
- Fakes: `RevenueCatFake`, `StorageFake` for isolated unit tests
- `Event::fake()` used in all integration tests touching broadcasting
- `Queue::fake()` used in all integration tests touching job dispatch
- Playwright config: local Chromium + Firefox, headed + headless modes
- `vitest.config.ts` for Vue component tests
- GitHub Actions workflow stub (CI config skeleton — wired per product)

---

## Phase 1 — Auth

### Unit
- `User` model: attribute casting, fillable, hidden fields
- Password hashing service
- Email verification token generation and expiry

### Integration (Feature)
- `POST /api/v1/register`: happy path, duplicate email, missing fields, invalid email format
- `POST /api/v1/login`: valid credentials, wrong password, unverified email blocked
- `POST /api/v1/logout`: token revoked, subsequent requests return 401
- `POST /api/v1/forgot-password`: mail dispatched, invalid email handled gracefully
- `POST /api/v1/reset-password`: valid token, expired token, password mismatch
- `GET /api/v1/email/verify/{id}/{hash}`: valid link, already verified, expired link

### E2E (Playwright)
```
register → check email → click verify link → redirected to dashboard
forgot password → check email → click reset link → enter new password → login succeeds
unauthenticated user visits /dashboard → redirected to /login
```

### Acceptance (Pest)
```
a guest can register with a valid email and password
a registered user receives a verification email
a user cannot access the dashboard without verifying their email
a user can reset their password via email link
a user is redirected to login when accessing a protected route unauthenticated
```

---

## Phase 2 — Subscriptions

### Unit
- `RevenueCatService`: webhook payload parsing, entitlement mapping, plan lookup from config
- `User`: `isSubscribed()`, `onTrial()`, `hasExpired()`, `onGracePeriod()`
- `HasActiveSubscription` middleware: subscribed passes, unsubscribed blocked, grace period logic

### Integration (Feature)
- Webhook `INITIAL_PURCHASE`: user marked subscribed, plan stored
- Webhook `RENEWAL`: `expires_at` extended
- Webhook `CANCELLATION`: status updated, grace period set
- Webhook `EXPIRATION`: subscription marked expired
- Webhook with invalid signature: returns 401, no state change
- Filament: superadmin can override subscription status
- Filament: non-superadmin cannot access `/admin`

### E2E (Playwright)
```
unsubscribed user visits gated route → redirected to /upgrade
user completes Stripe checkout → subscription active → gated route accessible
subscribed user visits /account/billing → billing portal link present
```

### Acceptance (Pest)
```
a user without a subscription cannot access premium features
a user who subscribes gains immediate access to premium features
a cancelled subscription loses access after the grace period expires
a superadmin can manually grant subscription access to a user
a superadmin can manually revoke subscription access from a user
an invalid RevenueCat webhook signature is rejected without side effects
```

---

## Phase 3 — File Storage

### Unit
- `StorageService`: signed URL generation, file path construction, deletion
- Upload validation rules: allowed MIME types, max file size

### Integration (Feature)
- `POST /api/v1/upload`: valid file stored to DO Spaces, response includes signed URL
- `POST /api/v1/upload`: oversized file rejected with 422
- `POST /api/v1/upload`: disallowed MIME type rejected with 422
- `GET` signed URL: accessible within expiry window
- User deletion observer: all user files deleted from DO Spaces

### E2E (Playwright)
```
user uploads file via UI → success confirmation → signed URL loads file correctly
user deletes account → files no longer accessible via previously signed URL
```

### Acceptance (Pest)
```
a user can upload a file and receive a secure link to access it
an expired signed URL cannot be used to access a file
files are automatically deleted when a user deletes their account
a file with a disallowed type is rejected at upload
```

---

## Phase 4 — Async AI Jobs + WebSockets

### Unit
- `GenerationJob`: processes API response, stores result URL, fires `GenerationCompleted`
- `GenerationJob`: handles third-party API timeout, retries correctly (3x), fires `GenerationFailed`
- `GenerationStarted`, `GenerationCompleted`, `GenerationFailed`: correct channel, correct payload
- `Generation` model: status transitions (`pending` → `processing` → `completed` / `failed`)

### Integration (Feature)
- Job dispatched: `generations` record created with `pending` status
- Job completes: status → `completed`, `result_url` stored
- Job fails after max retries: status → `failed`, `GenerationFailed` event fired
- `GenerationCompleted` broadcasts on correct private channel (`user.{id}`)
- Private channel auth: authenticated user can subscribe to own channel
- Private channel auth: authenticated user cannot subscribe to another user's channel
- Private channel auth: unauthenticated request returns 403
- Presence channel auth: authenticated user can join
- Presence channel auth: unauthenticated user cannot join
- `GET /api/v1/generations/{id}`: returns correct status for own generation
- `GET /api/v1/generations/{id}`: returns 403 for another user's generation

### E2E (Playwright)
```
user triggers generation → status indicator shows "processing"
→ without page refresh, result appears when job completes
→ toast notification shown

user triggers generation → job fails
→ without page refresh, error state shown
→ retry option available

WebSocket connection drops mid-generation
→ polling fallback activates
→ result still delivered when job completes
```

### Acceptance (Pest)
```
a user who triggers a generation sees real-time status updates without refreshing
a completed generation result appears in the UI without a page refresh
a failed generation notifies the user with a clear error message and retry option
a user cannot subscribe to another user's private channel
a user cannot view another user's generation record
the polling fallback delivers the result when the WebSocket connection is unavailable
```

---

## Phase 5 — Mobile (Capacitor)

### Unit
- Native bridge utilities: safe area, status bar config
- FCM token registration payload validation
- Push notification payload parsing

### Integration (Feature)
- `POST /api/v1/notifications/register-token`: token stored against user
- Push notification dispatched when `GenerationCompleted` fires
- Push notification payload includes correct deep link

### E2E (Playwright — mobile viewport)
```
auth pages render correctly in mobile viewport (375px)
navigation works in mobile shell (sidebar opens/closes)
generation status updates via WebSocket in mobile viewport
push notification deep link navigates to correct result page
```

### Acceptance (Pest)
```
a mobile user can register, verify email, and log in
a mobile user receives a push notification when their generation completes
the app handles loss of network connectivity gracefully and recovers
the push notification deep link opens the correct result
```

**Note on native testing:** Playwright covers the web layer wrapped by Capacitor. Native gesture and device-specific behaviour (hardware back button, status bar, safe areas on physical devices) requires manual testing on physical devices or BrowserStack. Document this in the product README.

---

## Phase 6 — Hardening

### Integration (Feature)
- `saas:install`: idempotent, runs cleanly on fresh database, handles already-run state
- All required `.env` variables validated on boot — app fails fast with clear error if missing
- Queue connection failure: handled gracefully, logged, does not crash app

### E2E (Playwright — full happy path)
```
register → verify email → subscribe → trigger generation
→ result appears in real-time → file accessible via signed URL
→ account settings accessible → billing portal accessible
```
```
register → trigger generation without subscription
→ blocked with upgrade prompt → subscribe → generation succeeds
```
```
superadmin logs in → views user list → overrides subscription
→ impersonates user → verifies access → exits impersonation
```

### Acceptance (Pest)
```
a developer can clone the template and have it running locally in under 30 minutes
all starter features work correctly after Forge deployment
the superadmin panel is inaccessible to non-admin users
a user cannot access another user's data through any API endpoint
the app does not expose stack traces or internal errors in production responses
```

---

## Running tests
```bash
# PHP unit tests only
php artisan test --testsuite=Unit

# PHP feature (integration) tests
php artisan test --testsuite=Feature

# All PHP tests
php artisan test

# Acceptance (Pest)
./vendor/bin/pest

# Vue unit + component tests
npm run test

# Playwright E2E (headed)
npx playwright test

# Playwright E2E (headless, CI mode)
npx playwright test --reporter=list
```