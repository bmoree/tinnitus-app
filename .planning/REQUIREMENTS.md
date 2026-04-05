# Requirements: SaaS Starter (B2C)

**Defined:** 2026-04-02
**Core Value:** A developer can clone, run `saas:install`, and have a fully working foundation (auth, subscriptions, storage, real-time) running locally in under 30 minutes.

## v1 Requirements

### Authentication

- [x] **AUTH-01**: User can register with email and password
- [x] **AUTH-02**: User receives a verification email after registration and cannot access the app until verified
- [x] **AUTH-03**: User can log in with email and password and receive a Sanctum token
- [x] **AUTH-04**: User session persists across browser refresh (Sanctum token stored client-side)
- [x] **AUTH-05**: User can log out, revoking their Sanctum token
- [x] **AUTH-06**: User can request a password reset email
- [x] **AUTH-07**: User can reset password via a valid, non-expired email link
- [x] **AUTH-08**: User can update their name and email in account settings
- [x] **AUTH-09**: User can change their password in account settings
- [x] **AUTH-10**: User can permanently delete their own account

### Subscriptions

- [x] **SUB-01**: Entitlement gates are mapped in `config/revenuecat.php`; plans managed in RevenueCat dashboard (no local plans table)
- [x] **SUB-02**: RevenueCat webhook INITIAL_PURCHASE marks user as subscribed with plan and expiry stored
- [x] **SUB-03**: RevenueCat webhook RENEWAL extends `expires_at`
- [x] **SUB-04**: RevenueCat webhook CANCELLATION sets grace period
- [x] **SUB-05**: RevenueCat webhook EXPIRATION marks subscription as expired
- [x] **SUB-06**: Webhook with invalid signature is rejected (401) with no state change
- [x] **SUB-07**: `HasActiveSubscription` middleware blocks unsubscribed users from premium routes
- [x] **SUB-08**: Unsubscribed user visiting a gated route is redirected to the upgrade page
- [x] **SUB-09**: User model exposes `is_subscribed`, `plan`, `trial_ends_at`, `expires_at`
- [x] **SUB-10**: Trial period is managed by RevenueCat; local subscription stores period_type and reflects trial status
- [x] **SUB-11**: Grace period after cancellation is managed by RevenueCat; local subscription status reflects in_grace_period state
- [x] **SUB-12**: User can complete RevenueCat Web Billing checkout flow (presentPaywall) and gain immediate subscription access
- [x] **SUB-13**: Subscribed user can access RevenueCat customer portal (managementUrl) via account settings
- [x] **SUB-14**: One-time purchase products are supported via RevenueCat

### Superadmin Panel

- [x] **ADM-01**: Superadmin can view, search, and filter the user list in Filament
- [x] **ADM-02**: Superadmin can manually override a user's subscription status
- [x] **ADM-03**: Superadmin can impersonate a user and exit impersonation
- [x] **ADM-04**: Superadmin can ban or suspend a user
- [x] **ADM-05**: Superadmin can view generation history per user
- [x] **ADM-06**: Superadmin can view queue and failed job dashboard
- [x] **ADM-07**: Non-superadmin cannot access `/admin`

### File Storage

- [x] **STOR-01**: User can upload a file via API; file is stored in DigitalOcean Spaces
- [x] **STOR-02**: API returns a signed URL for secure access to the uploaded file
- [x] **STOR-03**: Signed URL expires after a configurable window
- [x] **STOR-04**: File upload rejects oversized files (422)
- [x] **STOR-05**: File upload rejects disallowed MIME types (422)
- [x] **STOR-06**: All user files are automatically deleted when the user deletes their account
- [x] **STOR-07**: CDN endpoint is configurable via `.env`

### Async AI Job Pipeline

- [x] **GEN-01**: `generations` table tracks job state with fields: id, user_id, status, result_url, error, timestamps
- [x] **GEN-02**: `GenerationJob` base class handles third-party API call with 3x retry logic
- [x] **GEN-03**: Successful job stores result to DO Spaces and fires `GenerationCompleted` event
- [x] **GEN-04**: Job failed after max retries fires `GenerationFailed` event and marks status as failed
- [x] **GEN-05**: `GenerationStarted`, `GenerationCompleted`, `GenerationFailed` events broadcast via Reverb
- [x] **GEN-06**: `GET /api/v1/generations/{id}` returns status for the authenticated user's own generation
- [x] **GEN-07**: User receives 403 when attempting to view another user's generation

### WebSockets

- [x] **WS-01**: Reverb server is installed and configured to run as a Forge daemon
- [x] **WS-02**: Private channel `user.{id}` — authenticated users can only subscribe to their own channel
- [x] **WS-03**: Unauthenticated request to subscribe to a private channel returns 403
- [x] **WS-04**: Presence channel scaffold `{product}.session.{id}` is included for multi-user products
- [x] **WS-05**: `useChannel` Vue composable subscribes, listens to events, and cleans up on unmount
- [x] **WS-06**: `usePresenceChannel` Vue composable tracks join/leave/member list
- [x] **WS-07**: `useGeneration` Vue composable listens to Reverb and updates status without polling
- [x] **WS-08**: `useGeneration` falls back to a single HTTP poll if WebSocket connection drops
- [x] **WS-09**: Toast notification fires automatically on `GenerationCompleted`

### Vue SPA Shell

- [x] **SPA-01**: Login page with email/password form and error handling
- [x] **SPA-02**: Register page with email/password form and validation
- [x] **SPA-03**: Forgot password page (sends reset email)
- [x] **SPA-04**: Reset password page (validates token, sets new password)
- [x] **SPA-05**: Email verification landing page
- [x] **SPA-06**: Empty dashboard shell (placeholder for per-product content)
- [x] **SPA-07**: Upgrade/pricing page using RevenueCat Web Billing (presentPaywall)
- [x] **SPA-08**: Account settings page: name, email, password, delete account, billing portal link
- [x] **SPA-09**: Sidebar and mobile nav shell (collapsible, per-product nav items hookable)
- [x] **SPA-10**: Axios client configured with auth header injection and 401 → login redirect
- [x] **SPA-11**: Auth route guard: unauthenticated users redirected to login
- [x] **SPA-12**: Subscription route guard: unsubscribed users redirected to upgrade
- [x] **SPA-13**: shadcn-style base components: Button, Input, Card, Toast, Modal, Badge
- [x] **SPA-14**: FCM push notification bridge configured in Vue SPA

### Mobile (Capacitor)

- [x] **MOB-01**: Capacitor installed and configured — same Vue SPA runs as iOS and Android app
- [x] **MOB-02**: `capacitor.config.ts` with app ID and server URL per environment
- [x] **MOB-03**: `vite.config.ts` has separate web and mobile build targets
- [x] **MOB-04**: `npm run build:mobile` script works and is documented
- [x] **MOB-05**: Safe area insets applied correctly on iOS
- [x] **MOB-06**: Status bar configured for iOS and Android
- [x] **MOB-07**: Hardware back button handled on Android
- [x] **MOB-08**: Network connectivity detection triggers WebSocket polling fallback
- [x] **MOB-09**: FCM plugin installed; `POST /api/v1/notifications/register-token` stores token against user
- [x] **MOB-10**: Push notification dispatched when `GenerationCompleted` fires
- [x] **MOB-11**: Push notification payload includes deep link to the result
- [ ] **MOB-12**: Full starter feature set verified on iOS Simulator and Android Emulator

### Dev Environment

- [ ] **DEVENV-01**: Developer can start the complete local dev environment with a single command on a new machine using container images (Docker/Podman) — no manual service installation required
- [ ] **DEVENV-02**: Phase 1 dev environment includes the application server, database, and a mail catcher for email testing
- [x] **DEVENV-03**: Dev environment updated in Phase 4 to include Redis (required for Horizon queue and Reverb pub/sub)
- [x] **DEVENV-04**: Dev environment updated in Phase 7 to include local S3-compatible object storage (e.g. MinIO) so storage features work without a real DO Spaces account
- [x] **DEVENV-05**: Dev environment setup and service descriptions are documented in README alongside `saas:install`

### Developer Experience

- [x] **DX-01**: `saas:install` command: generates app key, runs migrations, seeds plans, creates superadmin, publishes Filament assets, creates storage symlink
- [x] **DX-02**: `saas:install` is idempotent — safe to run multiple times on the same environment
- [x] **DX-03**: `saas:install` fails fast with a clear error if required `.env` variables are missing
- [x] **DX-04**: Optional demo user seed for local development (prompted by `saas:install`)
- [x] **DX-05**: `.env.example` documents every variable with description and example value
- [x] **DX-06**: `README.md` covers full setup, build targets, and Forge deployment checklist
- [x] **DX-07**: New product can be scaffolded and running locally in under 30 minutes from clone

### Test Infrastructure

- [x] **TEST-01**: `phpunit.xml` configured with separate `unit` and `feature` suites
- [x] **TEST-02**: `UserFactory` with states: `subscribed`, `unsubscribed`, `on_trial`, `expired`
- [x] **TEST-03**: `GenerationFactory` with states: `pending`, `processing`, `completed`, `failed`
- [x] **TEST-04**: `RevenueCatFake` for isolated webhook/entitlement unit tests
- [x] **TEST-05**: `StorageFake` for isolated storage unit tests
- [x] **TEST-06**: Vitest + Vue Test Utils configured for Vue component tests
- [x] **TEST-07**: Playwright configured for E2E tests (Chromium + Firefox, headed + headless)
- [x] **TEST-08**: Phase-level test coverage: unit, integration (Feature), acceptance (Pest), and E2E per phase

## v2 Requirements

### Enhancements

- **ENH-01**: GitHub Actions CI workflow wired per product (stub included in v1)
- **ENH-02**: Landing page shell included in starter
- **ENH-03**: Composer package extraction of proven shared patterns (warranted at 5+ products)
- **ENH-04**: `STARTER_IMPROVEMENTS.md` template for logging per-product learnings

## Out of Scope

| Feature | Reason |
|---------|--------|
| Business logic / domain models | Infrastructure only — product logic is per-clone concern |
| Multi-tenancy | Each product is a standalone clone with no shared infrastructure |
| Social / OAuth login | Per-product concern if needed |
| Two-factor authentication | Per-product concern if needed |
| i18n / localisation | Per-product concern if needed |
| Credits / usage-based billing | Per-product concern if needed |
| CI/CD pipelines (wired) | Per-product; GitHub Actions stub included but not configured |
| Landing pages | Per-product |
| Role management (Filament) | Superadmin only; roles are a product concern |
| Laravel Cashier | Web-only Stripe; RevenueCat abstracts all payment surfaces |
| Inertia.js | Server-driven; incompatible with Capacitor mobile |

## Traceability

| Requirement | Phase | Status |
|-------------|-------|--------|
| AUTH-01 | Phase 1 | Complete |
| AUTH-02 | Phase 1 | Complete |
| AUTH-03 | Phase 1 | Complete |
| AUTH-04 | Phase 1 | Complete |
| AUTH-05 | Phase 1 | Complete |
| AUTH-06 | Phase 1 | Complete |
| AUTH-07 | Phase 1 | Complete |
| AUTH-08 | Phase 3 | Complete |
| AUTH-09 | Phase 3 | Complete |
| AUTH-10 | Phase 3 | Complete |
| SUB-01 | Phase 4 | Complete |
| SUB-02 | Phase 4 | Complete |
| SUB-03 | Phase 4 | Complete |
| SUB-04 | Phase 4 | Complete |
| SUB-05 | Phase 4 | Complete |
| SUB-06 | Phase 4 | Complete |
| SUB-07 | Phase 4 | Complete |
| SUB-08 | Phase 4 | Complete |
| SUB-09 | Phase 4 | Complete |
| SUB-10 | Phase 4 | Complete |
| SUB-11 | Phase 4 | Complete |
| SUB-12 | Phase 5 | Complete |
| SUB-13 | Phase 5 | Complete |
| SUB-14 | Phase 5 | Complete |
| ADM-01 | Phase 6 | Complete |
| ADM-02 | Phase 6 | Complete |
| ADM-03 | Phase 6 | Complete |
| ADM-04 | Phase 6 | Complete |
| ADM-05 | Phase 6 | Complete |
| ADM-06 | Phase 6 | Complete |
| ADM-07 | Phase 6 | Complete |
| STOR-01 | Phase 7 | Complete |
| STOR-02 | Phase 7 | Complete |
| STOR-03 | Phase 7 | Complete |
| STOR-04 | Phase 7 | Complete |
| STOR-05 | Phase 7 | Complete |
| STOR-06 | Phase 7 | Complete |
| STOR-07 | Phase 7 | Complete |
| GEN-01 | Phase 8 | Complete |
| GEN-02 | Phase 8 | Complete |
| GEN-03 | Phase 8 | Complete |
| GEN-04 | Phase 8 | Complete |
| GEN-05 | Phase 8 | Complete |
| GEN-06 | Phase 8 | Complete |
| GEN-07 | Phase 8 | Complete |
| WS-01 | Phase 9 | Complete |
| WS-02 | Phase 9 | Complete |
| WS-03 | Phase 9 | Complete |
| WS-04 | Phase 9 | Complete |
| WS-05 | Phase 9 | Complete |
| WS-06 | Phase 9 | Complete |
| WS-07 | Phase 9 | Complete |
| WS-08 | Phase 9 | Complete |
| WS-09 | Phase 9 | Complete |
| SPA-01 | Phase 2 | Complete |
| SPA-02 | Phase 2 | Complete |
| SPA-03 | Phase 2 | Complete |
| SPA-04 | Phase 2 | Complete |
| SPA-05 | Phase 2 | Complete |
| SPA-06 | Phase 2 | Complete |
| SPA-07 | Phase 5 | Complete |
| SPA-08 | Phase 3 | Complete |
| SPA-09 | Phase 2 | Complete |
| SPA-10 | Phase 2 | Complete |
| SPA-11 | Phase 2 | Complete |
| SPA-12 | Phase 5 | Complete |
| SPA-13 | Phase 2 | Complete |
| SPA-14 | Phase 10 | Complete |
| MOB-01 | Phase 10 | Complete |
| MOB-02 | Phase 10 | Complete |
| MOB-03 | Phase 10 | Complete |
| MOB-04 | Phase 10 | Complete |
| MOB-05 | Phase 10 | Complete |
| MOB-06 | Phase 10 | Complete |
| MOB-07 | Phase 10 | Complete |
| MOB-08 | Phase 10 | Complete |
| MOB-09 | Phase 10 | Complete |
| MOB-10 | Phase 10 | Complete |
| MOB-11 | Phase 10 | Complete |
| MOB-12 | Phase 10 | Pending |
| DEVENV-01 | Phase 1 | Pending |
| DEVENV-02 | Phase 1 | Pending |
| DEVENV-03 | Phase 4 | Complete |
| DEVENV-04 | Phase 7 | Complete |
| DEVENV-05 | Phase 12 | Complete |
| DX-01 | Phase 12 | Complete |
| DX-02 | Phase 12 | Complete |
| DX-03 | Phase 12 | Complete |
| DX-04 | Phase 12 | Complete |
| DX-05 | Phase 12 | Complete |
| DX-06 | Phase 12 | Complete |
| DX-07 | Phase 12 | Complete |
| TEST-01 | Phase 11 | Complete |
| TEST-02 | Phase 11 | Complete |
| TEST-03 | Phase 11 | Complete |
| TEST-04 | Phase 11 | Complete |
| TEST-05 | Phase 11 | Complete |
| TEST-06 | Phase 11 | Complete |
| TEST-07 | Phase 11 | Complete |
| TEST-08 | Phase 11 | Complete |

**Coverage:**
- v1 requirements: 100 total
- Mapped to phases: 100
- Unmapped: 0 ✓

---
*Requirements defined: 2026-04-02*
*Last updated: 2026-04-02 after roadmap creation*
