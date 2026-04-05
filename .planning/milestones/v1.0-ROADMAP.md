# Roadmap: SaaS Starter (B2C)

## Overview

Sixteen phases deliver a production-ready Laravel + Vue SPA + Capacitor template. Phases 1–3 establish auth and the Vue shell. Phases 4–6 layer subscriptions and the superadmin panel. Phases 7–9 add file storage, async AI jobs, and real-time WebSockets. Phase 10 wraps the SPA as native iOS/Android. Phases 11–12 harden test infrastructure and developer experience. Phases 13–16 remediate findings from the 2026-04-04 tech lead review: security hardening, correctness fixes, test quality, and template polish.

## Phases

**Phase Numbering:**
- Integer phases (1, 2, 3): Planned milestone work
- Decimal phases (2.1, 2.2): Urgent insertions (marked with INSERTED)

Decimal phases appear between their surrounding integers in numeric order.

- [x] **Phase 1: Laravel Foundation** - Laravel 11 + Sanctum auth API with email verification, password reset, and containerized dev environment (completed 2026-04-02)
- [x] **Phase 2: Vue SPA Shell** - Auth pages, base components, Axios client, route guards, nav shell (completed 2026-04-02)
- [x] **Phase 2.1: Project Restructure & HTTPS Dev Domains** - Move to backend/ + clients/vue/, Caddy HTTPS proxy for .test domains (INSERTED) (completed 2026-04-02)
- [x] **Phase 3: Account Settings** - Name/email/password update and account deletion, wired end-to-end (completed 2026-04-02)
- [x] **Phase 4: Subscriptions Backend** - RevenueCat webhook ingestion, subscription state, middleware (completed 2026-04-02)
- [x] **Phase 5: Subscriptions Frontend** - Upgrade page, RevenueCat Web Billing, subscription route guard, billing portal (completed 2026-04-02)
- [x] **Phase 6: Superadmin Panel** - Filament user management, subscription override, impersonation, ban (completed 2026-04-04)
- [x] **Phase 7: File Storage** - DigitalOcean Spaces upload API, signed URLs, CDN config, deletion observer (completed 2026-04-04)
- [x] **Phase 8: Async AI Jobs** - generations table, GenerationJob base class, broadcast events, status endpoint (completed 2026-04-04)
- [x] **Phase 9: WebSockets** - Reverb server, private/presence channels, Vue composables, toast wiring (completed 2026-04-03)
- [x] **Phase 10: Mobile (Capacitor)** - Capacitor setup, native bridges, FCM push notifications, device verification (completed 2026-04-03)
- [x] **Phase 11: Test Infrastructure** - PHPUnit suites, factories, fakes, Vitest, Playwright configured (completed 2026-04-04)
- [x] **Phase 12: Hardening & DX** - saas:install finalised, idempotent, .env.example, README, 30-min setup verified (completed 2026-04-04)
- [x] **Phase 13: Security Hardening** - Rate limiting, admin gate, impersonation guards, open redirects, token expiry, timing-safe comparisons, security headers (completed 2026-04-04)
- [x] **Phase 14: Correctness Fixes** - Echo auth, MobileNav icons, account deletion cleanup, null crashes, DB indexes, infrastructure defaults (completed 2026-04-04)
- [x] **Phase 15: Test Quality & Coverage** - Delete fake tests, webhook handler integration tests, 6 untested controllers, missing factories, edge cases (completed 2026-04-04)
- [x] **Phase 16: Polish & Template Readiness** - Configurable branding, cross-platform setup, 404 page, accessibility, enum consistency, gitignore cleanup (completed 2026-04-04)
- [x] **Phase 17: Integration & Tech Debt Closure** - Fix revenuecat_id webhook bug, env docs, Axios 403 interceptor, push deep link, FCM channel, channel auth guard (completed 2026-04-04)
- [x] **Phase 18: Mobile App Store Readiness** - ToS acceptance, restore purchases, keyboard handling, Sentry, onboarding skeleton, bottom tabs, splash routing, skeletons, offline banner, support (completed 2026-04-04)
- [x] **Phase 19: Feature Toggle: Paid Mode Gate** - PAID_MODE_ENABLED flag, middleware bypass, config endpoint, UI hide/show, artisan commands (completed 2026-04-04)

## Phase Details

### Phase 1: Laravel Foundation
**Goal**: Laravel 11 API is running with Sanctum authentication — register, verify, login, logout, and password reset all work end-to-end
**Depends on**: Nothing (first phase)
**Requirements**: AUTH-01, AUTH-02, AUTH-03, AUTH-04, AUTH-05, AUTH-06, AUTH-07, DEVENV-01, DEVENV-02
**Success Criteria** (what must be TRUE):
  1. A new user can register with email and password and receives a verification email
  2. An unverified user cannot access protected API routes
  3. A verified user can log in and receive a Sanctum token that persists across requests
  4. A logged-in user can log out, revoking their token (subsequent requests return 401)
  5. A user can request and complete a password reset via email link
  6. Developer can run a single command on a fresh machine to bring up the full dev environment (app, DB, mail catcher) with no manual service installation
**Plans**:
  - Plan 01 (Wave 1): Laravel 11 project + Sail dev environment (DEVENV-01, DEVENV-02)
  - Plan 02 (Wave 2): Users migration + User model + Sanctum config (AUTH-01–05 foundation)
  - Plan 03 (Wave 3): Auth API controllers + routes + smoke test (AUTH-01–07)

### Phase 2: Vue SPA Shell
**Goal**: The Vue 3 SPA is wired to the auth API with all auth pages, base UI components, Axios client, auth route guard, and nav shell in place
**Depends on**: Phase 1
**Requirements**: SPA-01, SPA-02, SPA-03, SPA-04, SPA-05, SPA-06, SPA-09, SPA-10, SPA-11, SPA-13
**Success Criteria** (what must be TRUE):
  1. A user can register, verify email, log in, and land on the dashboard — all via the Vue SPA
  2. An unauthenticated user navigating to a protected route is redirected to the login page
  3. Axios automatically attaches the auth token to every request and redirects to login on 401
  4. The sidebar and mobile nav shell render with placeholder nav items
  5. shadcn-style Button, Input, Card, Toast, Modal, and Badge components are available
**Plans**: 3 plans
Plans:
- [x] 02-01-PLAN.md — Vue 3 + TypeScript + Vite scaffold with shadcn-vue components (SPA-13)
- [x] 02-02-PLAN.md — Axios client, Pinia auth store, Vue Router with auth guard (SPA-10, SPA-11)
- [x] 02-03-PLAN.md — Auth pages, layouts, nav shell, and dashboard (SPA-01–06, SPA-09)
**UI hint**: yes

### Phase 02.1: Project Restructure & HTTPS Dev Domains (INSERTED)

**Goal**: Laravel moves to backend/, Vue SPA moves to clients/vue/, a Caddy reverse proxy serves all services over HTTPS .test domains (api.saas.test, vue.saas.test), and all existing functionality still works
**Depends on**: Phase 2
**Requirements**: DEVENV-06
**Success Criteria** (what must be TRUE):
  1. Laravel lives in backend/ and serves the API at https://api.saas.test
  2. Vue SPA lives in clients/vue/ and is accessible at https://vue.saas.test
  3. clients/react/ directory exists as a placeholder for the future React client
  4. Caddy reverse proxy container routes .test domains to the correct backend services with HTTPS (mkcert)
  5. Vue SPA Vite dev server proxies API calls to https://api.saas.test (no CORS issues)
  6. All Phase 1 auth endpoints still work (register, login, verify, logout, password reset)
  7. All Phase 2 Vue SPA functionality still works (auth pages, nav shell, route guards)
  8. A developer can bring up the full environment with a single docker compose command
**Plans**: 3 plans
Plans:
- [x] 02.1-01-PLAN.md — Directory restructure: git mv Laravel to backend/, Vue SPA to clients/vue/, scaffold React placeholder (DEVENV-06)
- [x] 02.1-02-PLAN.md — Docker infrastructure: PHP-FPM, Nginx, Caddy HTTPS proxy, compose.yaml, Makefile, setup/cleanup scripts (DEVENV-06)
- [x] 02.1-03-PLAN.md — Config tuning: Vite proxy, Axios, CORS, Sanctum, README, CLAUDE.md (DEVENV-06)

### Phase 3: Account Settings
**Goal**: A logged-in user can manage their profile (name, email, password) and permanently delete their account from the account settings page
**Depends on**: Phase 2
**Requirements**: AUTH-08, AUTH-09, AUTH-10, SPA-08
**Success Criteria** (what must be TRUE):
  1. A logged-in user can update their name and email and see the change immediately
  2. A logged-in user can change their password (old password required)
  3. A logged-in user can delete their account; all their data is removed and they are logged out
  4. The account settings page renders with name, email, password, and delete account sections
**Plans**: 2 plans
Plans:
- [x] 03-01-PLAN.md — Backend API: migration, controllers, routes for profile/password/delete (AUTH-08, AUTH-09, AUTH-10)
- [x] 03-02-PLAN.md — Vue SPA: settings page with profile, password, danger zone, billing placeholder (SPA-08)
**UI hint**: yes

### Phase 4: Subscriptions Backend
**Goal**: RevenueCat webhooks are ingested and verified, subscription state is stored on the user model, and the HasActiveSubscription middleware gates premium routes
**Depends on**: Phase 1
**Requirements**: SUB-01, SUB-02, SUB-03, SUB-04, SUB-05, SUB-06, SUB-07, SUB-08, SUB-09, SUB-10, SUB-11, DEVENV-03
**Success Criteria** (what must be TRUE):
  1. A webhook with a valid signature for INITIAL_PURCHASE marks the user as subscribed with plan and expiry stored
  2. RENEWAL extends expires_at; CANCELLATION sets grace period; EXPIRATION marks subscription expired
  3. A webhook with an invalid signature returns 401 and causes no state change
  4. An unsubscribed user hitting a middleware-protected route receives a redirect response (not 200)
  5. Trial period and grace period are managed by RevenueCat; local subscription status reflects active/grace/billing-retry states
  6. Dev environment updated with Redis; Horizon queue workers start automatically in dev
**Plans**: 3 plans
Plans:
- [x] 04-01-PLAN.md — Database migrations, config/revenuecat.php, Horizon + Redis queue setup (SUB-01, DEVENV-03)
- [x] 04-02-PLAN.md — Subscription/WebhookEvent models, User model accessors, RevenueCatService, webhook controller + job (SUB-02, SUB-03, SUB-04, SUB-05, SUB-06, SUB-09)
- [x] 04-03-PLAN.md — EnsureUserIsEntitled middleware, route wiring, smoke test (SUB-07, SUB-08, SUB-10, SUB-11)

### Phase 5: Subscriptions Frontend
**Goal**: An unsubscribed user is redirected to the upgrade page, can complete checkout via RevenueCat Web Billing (presentPaywall), and a subscribed user can access the billing portal
**Depends on**: Phase 4, Phase 2
**Requirements**: SUB-12, SUB-13, SUB-14, SPA-07, SPA-12
**Success Criteria** (what must be TRUE):
  1. An unsubscribed user navigating to a subscription-guarded route is redirected to the upgrade page
  2. The upgrade/pricing page renders available plans and initiates checkout via RevenueCat Web Billing (presentPaywall)
  3. After successful checkout, the user gains immediate access to premium routes
  4. A subscribed user can open the RevenueCat customer portal (managementUrl) from account settings
  5. One-time purchase products appear alongside subscription plans on the upgrade page
**Plans**: 2 plans
Plans:
- [x] 05-01-PLAN.md — RC SDK install, subscription types/store, RC plugin, subscription route guard (SPA-12)
- [x] 05-02-PLAN.md — Upgrade page with presentPaywall, billing section activation, nav item (SUB-12, SUB-13, SUB-14, SPA-07)
**UI hint**: yes

### Phase 6: Superadmin Panel
**Goal**: A superadmin can manage users, override subscription state, impersonate any user, and monitor queue health via Filament at /admin
**Depends on**: Phase 4
**Requirements**: ADM-01, ADM-02, ADM-03, ADM-04, ADM-05, ADM-06, ADM-07
**Success Criteria** (what must be TRUE):
  1. A superadmin can view, search, and filter the full user list in Filament
  2. A superadmin can override a user's subscription status and the change takes effect immediately
  3. A superadmin can impersonate a user and exit impersonation to return to their own session
  4. A superadmin can ban or suspend a user; banned users cannot log in
  5. A non-superadmin attempting to access /admin receives a 403 or redirect
**Plans**: 2 plans
Plans:
- [x] 06-01-PLAN.md — Filament install, AdminPanelProvider, migration (is_superadmin/ban/override), User model updates, ban middleware (ADM-02, ADM-04, ADM-07)
- [x] 06-02-PLAN.md — UserResource with search/filter/actions, subscription + generations relation managers, Horizon nav link (ADM-01, ADM-03, ADM-05, ADM-06)
**UI hint**: yes

### Phase 7: File Storage
**Goal**: Files can be uploaded via API to DigitalOcean Spaces, served via signed CDN URLs, and automatically cleaned up when a user deletes their account
**Depends on**: Phase 1
**Requirements**: STOR-01, STOR-02, STOR-03, STOR-04, STOR-05, STOR-06, STOR-07, DEVENV-04
**Success Criteria** (what must be TRUE):
  1. An authenticated user can upload a file via API and it appears in DigitalOcean Spaces
  2. The API returns a signed URL that grants time-limited access to the file
  3. A file upload with an oversized file returns 422; a disallowed MIME type returns 422
  4. When a user deletes their account, all their stored files are removed from DO Spaces
  5. The CDN endpoint can be switched via .env with no code change
  6. Dev environment includes local S3-compatible storage; file upload and signed URL features work without a real DO Spaces account
**Plans**: 2 plans
Plans:
- [x] 07-01-PLAN.md — MinIO dev storage, filesystems config, storage config, File model/migration/factory (STOR-01, STOR-04, STOR-05, STOR-07, DEVENV-04)
- [x] 07-02-PLAN.md — Upload API, signed URL endpoint, FileService, UserObserver cleanup (STOR-01, STOR-02, STOR-03, STOR-06)

### Phase 8: Async AI Jobs
**Goal**: The generations table and GenerationJob base class are in place, broadcast events fire on job state changes, and the status endpoint enforces ownership
**Depends on**: Phase 7
**Requirements**: GEN-01, GEN-02, GEN-03, GEN-04, GEN-05, GEN-06, GEN-07
**Success Criteria** (what must be TRUE):
  1. Dispatching a generation job creates a generations row with status=pending, advancing through processing to completed or failed
  2. A successful job stores its result to DO Spaces and fires GenerationCompleted
  3. A job that fails after 3 retries fires GenerationFailed and marks status=failed
  4. GenerationStarted, GenerationCompleted, and GenerationFailed events are broadcast via Reverb
  5. A user can fetch their own generation status via GET /api/v1/generations/{id}; fetching another user's returns 403
**Plans**: 2 plans
Plans:
- [x] 08-01-PLAN.md — Generations migration, model, factory, enum, broadcast events, Horizon config (GEN-01, GEN-05)
- [x] 08-02-PLAN.md — Abstract GenerationJob, ExampleGenerationJob, status API endpoint with ownership (GEN-02, GEN-03, GEN-04, GEN-06, GEN-07)

### Phase 9: WebSockets
**Goal**: Reverb is running as a Forge daemon with private and presence channels, and Vue composables deliver real-time generation updates to the UI with a polling fallback
**Depends on**: Phase 8
**Requirements**: WS-01, WS-02, WS-03, WS-04, WS-05, WS-06, WS-07, WS-08, WS-09
**Success Criteria** (what must be TRUE):
  1. Reverb server runs as a Forge daemon and accepts authenticated WebSocket connections
  2. An authenticated user can subscribe to their private channel; an unauthenticated request returns 403
  3. The useChannel composable subscribes, receives events, and cleans up on component unmount
  4. The useGeneration composable updates job status in the UI in real-time without polling; if the WebSocket drops it falls back to a single HTTP poll
  5. A toast notification fires automatically when GenerationCompleted broadcasts
**Plans**: 2 plans
Plans:
- [x] 09-01-PLAN.md — Reverb install, broadcasting config, channels.php, Docker service, Caddy WS proxy (WS-01, WS-02, WS-03, WS-04)
- [x] 09-02-PLAN.md — Echo + Pusher.js, useChannel, usePresenceChannel, useGeneration composables, toast wiring (WS-05, WS-06, WS-07, WS-08, WS-09)

### Phase 10: Mobile (Capacitor)
**Goal**: The Vue SPA runs as a native iOS and Android app via Capacitor with native bridges, FCM push notifications, and the full starter feature set verified on both platforms
**Depends on**: Phase 9
**Requirements**: MOB-01, MOB-02, MOB-03, MOB-04, MOB-05, MOB-06, MOB-07, MOB-08, MOB-09, MOB-10, MOB-11, MOB-12, SPA-14
**Success Criteria** (what must be TRUE):
  1. The app installs and runs on iOS Simulator and Android Emulator from a single `npm run build:mobile`
  2. Safe area insets, status bar, and hardware back button behave correctly on each platform
  3. Network loss on a device triggers the WebSocket polling fallback automatically
  4. FCM token is registered on launch and a push notification is received on GenerationCompleted with a deep link to the result
  5. Auth, subscriptions, file upload, and real-time generation status all work on both platforms
**Plans**: 3 plans
Plans:
- [x] 10-01-PLAN.md — Capacitor install, native config, safe areas, StatusBar, back button, build:mobile script (MOB-01, MOB-02, MOB-03, MOB-04, MOB-05, MOB-06, MOB-07)
- [x] 10-02-PLAN.md — Network detection, FCM push bridge, device token API, push notification dispatch (MOB-08, MOB-09, MOB-10, MOB-11, SPA-14)
- [ ] 10-03-PLAN.md — Build verification and full feature set checkpoint on iOS/Android (MOB-12)
**UI hint**: yes

### Phase 11: Test Infrastructure
**Goal**: PHPUnit feature and unit suites, factories with lifecycle states, RevenueCatFake and StorageFake, Vitest, and Playwright are all configured and passing
**Depends on**: Phase 10
**Requirements**: TEST-01, TEST-02, TEST-03, TEST-04, TEST-05, TEST-06, TEST-07, TEST-08
**Success Criteria** (what must be TRUE):
  1. `php artisan test` runs unit and feature suites with zero failures on a fresh clone
  2. UserFactory and GenerationFactory produce correct states (subscribed, on_trial, expired, etc.) usable in tests
  3. RevenueCatFake and StorageFake allow webhook and storage tests with no real external calls
  4. `npm run test` runs Vitest component tests with zero failures
  5. `npm run test:e2e` runs Playwright tests in Chromium and Firefox (headed and headless)
**Plans**: 5 plans
Plans:
- [x] 11-01-PLAN.md — PHPUnit config, .env.testing, factories with lifecycle states, RevenueCatFake, StorageFake (TEST-01, TEST-02, TEST-03, TEST-04, TEST-05)
- [x] 11-02-PLAN.md — Vitest + Vue Test Utils config, Playwright config in clients/vue/ (TEST-06, TEST-07)
- [x] 11-03-PLAN.md — Backend unit tests: models, services, middleware, events (TEST-08)
- [x] 11-04-PLAN.md — Backend feature tests: auth, webhooks, storage, generations, channels, devices (TEST-08)
- [ ] 11-05-PLAN.md — Frontend component tests (Vitest) and E2E tests (Playwright) (TEST-06, TEST-07, TEST-08)

### Phase 12: Hardening & DX
**Goal**: saas:install is production-ready and idempotent, .env.example documents every variable, and a developer can clone and be running in under 30 minutes
**Depends on**: Phase 11
**Requirements**: DX-01, DX-02, DX-03, DX-04, DX-05, DX-06, DX-07, DEVENV-05
**Success Criteria** (what must be TRUE):
  1. Running `saas:install` on a fresh clone completes all setup steps (key, migrate, seed plans, superadmin, Filament assets, storage symlink) without error
  2. Running `saas:install` a second time on the same environment completes without error or duplicate data
  3. Running `saas:install` with a missing required .env variable fails fast with a clear, specific error message
  4. Every .env variable has a description and example value in .env.example
  5. A developer following only README.md can clone and have the full starter running locally in under 30 minutes
  6. README documents all dev environment commands and describes every service included
**Plans**: 2 plans
Plans:
- [x] 12-01-PLAN.md — saas:install command, idempotent seeders, documented .env.example files (DX-01, DX-02, DX-03, DX-04, DX-05)
- [x] 12-02-PLAN.md — README overhaul with features, API routes, testing, Forge deployment; setup.sh integration (DX-06, DX-07, DEVENV-05)

## Progress

**Execution Order:**
Phases execute in numeric order: 1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10 → 11 → 12 → 13 → 14 → 15 → 16

| Phase | Plans Complete | Status | Completed |
|-------|----------------|--------|-----------|
| 1. Laravel Foundation | 3/3 | Complete | 2026-04-02 |
| 2. Vue SPA Shell | 3/3 | Complete | 2026-04-02 |
| 2.1 Project Restructure | 3/3 | Complete | 2026-04-02 |
| 3. Account Settings | 2/2 | Complete | 2026-04-02 |
| 4. Subscriptions Backend | 3/3 | Complete | 2026-04-02 |
| 5. Subscriptions Frontend | 2/2 | Complete | 2026-04-02 |
| 6. Superadmin Panel | 1/2 | Complete    | 2026-04-04 |
| 7. File Storage | 1/2 | Complete    | 2026-04-04 |
| 8. Async AI Jobs | 0/2 | Complete    | 2026-04-04 |
| 9. WebSockets | 2/2 | Complete   | 2026-04-03 |
| 10. Mobile (Capacitor) | 2/3 | Complete    | 2026-04-03 |
| 11. Test Infrastructure | 4/5 | Complete    | 2026-04-04 |
| 12. Hardening & DX | 2/2 | Complete    | 2026-04-04 |
| 13. Security Hardening | 1/3 | Complete    | 2026-04-04 |
| 14. Correctness Fixes | 3/3 | Complete    | 2026-04-04 |
| 15. Test Quality & Coverage | 3/3 | Complete    | 2026-04-04 |
| 16. Polish & Template Readiness | 3/3 | Complete    | 2026-04-04 |
| 17. Integration & Tech Debt Closure | 1/1 | Complete    | 2026-04-04 |
| 18. Mobile App Store Readiness | 4/4 | Complete   | 2026-04-04 |
| 19. Feature Toggle: Paid Mode Gate | 1/1 | Complete    | 2026-04-04 |

### Phase 13: Security Hardening

**Goal:** Fix all CRITICAL and HIGH security findings from the 2026-04-04 tech lead review — rate limiting on auth endpoints, Filament superadmin gate, impersonation guards, open redirect fixes, Sanctum token expiration, timing-safe comparisons, webhook idempotency, mass assignment lockdown, DevSeeder guard, security headers, SVG upload removal, Reverb origin restriction, and password complexity
**Depends on:** Phase 12
**Source:** `docs/TECH-LEAD-REVIEW-2026-04-04.md` Section 6 Phase A (findings 1.1–1.13, 2.1 H-1 through H-12, H-26 through H-28)
**Success Criteria** (what must be TRUE):
  1. Login, register, and forgot-password endpoints are rate-limited (5/min per email+IP)
  2. Only superadmins can access /admin (canAccessPanel gate enforced)
  3. Impersonation guards prevent impersonating superadmins at the model level
  4. Redirect query params are validated as relative paths (no open redirects)
  5. Sanctum tokens expire after a configurable TTL (default 7 days)
  6. Webhook signature and email hash comparisons use hash_equals()
  7. Webhook events table has unique index on event_id with firstOrCreate pattern
  8. Admin-only fields (subscription_override, banned_at, ban_reason) removed from User $fillable
  9. DevSeeder only runs in local/testing environments
  10. Caddy serves all responses with HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy headers
  11. SVG removed from allowed upload MIME types
  12. Reverb allowed_origins restricted to actual SPA domains
  13. Password validation uses Password::defaults() with letters, numbers, uncompromised
  14. Filament bulk delete and edit-page delete guard against superadmin records
  15. FilamentInfoWidget removed from admin dashboard
**Plans:** 3/3 plans complete

Plans:
- [x] 13-01-PLAN.md — Backend auth hardening: rate limiting, token expiry, password rules, timing-safe comparisons, mass assignment lockdown (SEC-01, SEC-05, SEC-06, SEC-07, SEC-08, SEC-09, SEC-13)
- [ ] 13-02-PLAN.md — Filament admin hardening: impersonation guards, bulk delete/edit superadmin protection, widget cleanup (SEC-02, SEC-03, SEC-14, SEC-15)
- [ ] 13-03-PLAN.md — Open redirects, Caddy security headers, SVG removal, Reverb origin restriction (SEC-04, SEC-10, SEC-11, SEC-12)

### Phase 14: Correctness Fixes

**Goal:** Fix all functional bugs and correctness issues from the tech lead review — broken Echo auth, MobileNav icons, deleteAccount cleanup, RevenueCatService null crash, file upload memory, missing DB indexes, GenerationsRelationManager stub, is_superadmin toggle, dead-end registration flow, 401 interceptor, and infrastructure defaults
**Depends on:** Phase 13
**Source:** `docs/TECH-LEAD-REVIEW-2026-04-04.md` Section 6 Phase B (findings H-13 through H-25, plus MEDIUM backend/frontend/infra)
**Success Criteria** (what must be TRUE):
  1. Echo auth token updates after login (updateEchoAuth called, private channels work)
  2. MobileNav renders all icons (Settings, Sparkles added to icon map)
  3. Account deletion resets subscription store and RevenueCat state
  4. RevenueCatService handles missing unsubscribe_detected_at without crash
  5. File uploads use streaming (putFileAs) instead of file_get_contents
  6. PostgreSQL indexes exist on generations.user_id, device_tokens.user_id
  7. GenerationsRelationManager shows real columns (type, status, timestamps)
  8. is_superadmin toggle either works (in $fillable with self-demotion guard) or is removed
  9. Registration flow allows email verification resend (unauthenticated endpoint or token on register)
  10. 401 interceptor uses router.push instead of window.location.href
  11. Horizon worker service added to compose.yaml
  12. Redis bound to Docker network only (or password-protected)
  13. Nginx client_max_body_size aligned with app upload limit (50M)
  14. Login revokes existing tokens before creating new one (or expiration configured)
  15. FileService.deleteAllForUser uses chunk() instead of loading all records
**Plans:** 3/3 plans complete

Plans:
- [x] 14-01-PLAN.md — Backend: RevenueCatService null fix, FileService streaming/chunking, login token revocation, DB indexes, unauthenticated resend verification (SC-04, SC-05, SC-06, SC-09, SC-14, SC-15)
- [x] 14-02-PLAN.md — Frontend: Echo auth update, MobileNav icons, deleteAccount cleanup, 401 router.push, push listener cleanup (SC-01, SC-02, SC-03, SC-10)
- [x] 14-03-PLAN.md — Infrastructure: Horizon worker, Redis password, Nginx 50M alignment, GenerationsRelationManager real columns (SC-07, SC-08, SC-11, SC-12, SC-13)

### Phase 15: Test Quality and Coverage

**Goal:** Eliminate fake tests, add integration tests for all untested controllers and webhook handlers, fix misleading test names, and achieve comprehensive coverage across all business logic paths
**Depends on:** Phase 14
**Source:** `docs/TECH-LEAD-REVIEW-2026-04-04.md` Section 6 Phase C and Section 7 (test coverage gap analysis)
**Success Criteria** (what must be TRUE):
  1. ExampleTest files (Unit and Feature) deleted
  2. Integration tests exist for all 14 ProcessRevenueCatWebhook event handlers that verify actual DB state changes (not Queue::fake)
  3. Feature tests exist for UpdateProfileController, ChangePasswordController, ResendPendingEmailVerificationController, CancelPendingEmailController, VerifyPendingEmailController, ResendEmailVerificationController
  4. Banned user login test exists and passes
  5. Misleading test names fixed (EmailVerificationTest, GenerationJobTest)
  6. Missing edge case tests added: rate limiting, expired tokens, 404s, wrong password, duplicate tokens
  7. DeviceTokenFactory and WebhookEventFactory created with HasFactory trait on both models
  8. Webhook tests verify subscription creation, renewal, cancellation, and expiration outcomes
  9. All tests pass with zero failures on fresh clone
  10. No test uses assertTrue(true) or equivalent no-ops
**Plans:** 3/3 plans complete

Plans:
- [x] 15-01-PLAN.md — Delete fake tests, create missing factories, feature tests for 6 untested controllers (TC-01, TC-03, TC-07, TC-10)
- [x] 15-02-PLAN.md — Integration tests for all 14 ProcessRevenueCatWebhook event handlers (TC-02, TC-08)
- [x] 15-03-PLAN.md — Fix misleading test names, banned user test, edge case tests (TC-04, TC-05, TC-06, TC-09)

### Phase 16: Polish and Template Readiness

**Goal:** Clean up all remaining MEDIUM/LOW findings — replace hardcoded branding, fix infrastructure defaults, add gitignore entries, make setup.sh cross-platform, add 404 page, extract shared error composable, fix accessibility gaps, and ensure the template is distribution-ready
**Depends on:** Phase 15
**Source:** `docs/TECH-LEAD-REVIEW-2026-04-04.md` Section 6 Phase D (MEDIUM/LOW findings across all domains)
**Success Criteria** (what must be TRUE):
  1. "SaaS Starter" branding in Vue components replaced with VITE_APP_NAME
  2. Deep link scheme (saas://) configurable via env
  3. Capacitor appId documented as requiring change per product
  4. composer.json description updated from Laravel skeleton default
  5. default.profraw and .phpunit.result.cache added to .gitignore
  6. PHP Docker image uses php.ini-production as base
  7. setup.sh works on both macOS and Linux
  8. 404/NotFound page exists and catch-all route renders it
  9. Error handling extracted to shared useFormErrors() composable
  10. Form error messages have aria-live/role="alert" for accessibility
  11. CORS max_age set to 7200 (not 0)
  12. Subscription model uses PHP enums (consistent with GenerationStatus pattern)
  13. SubscriptionState type either used by store or removed
  14. Presence channel has authorization documentation/warning
  15. All LOW findings from tech lead review addressed or documented as accepted
**Plans:** 3/3 plans complete

Plans:
- [x] 16-01-PLAN.md — Backend polish: Subscription PHP enums, composer.json, CORS max_age, php.ini-production, gitignore, presence channel docs
- [x] 16-02-PLAN.md — Frontend polish: VITE_APP_NAME branding, 404 page, useFormErrors composable, aria-live accessibility, SubscriptionState cleanup
- [x] 16-03-PLAN.md — Infrastructure: cross-platform setup.sh, Capacitor appId docs, deep link env config

### Phase 17: Integration & Tech Debt Closure

**Goal:** Fix the 7 tech debt items from the v1.0 milestone audit: revenuecat_id webhook lookup bug, VITE_REVENUECAT_WEB_API_KEY env doc, Axios 403 interceptor, push deep link target, FCM channel stub, implicit channel auth guard, and MOB-12 verification
**Depends on:** Phase 16
**Source:** `.planning/v1.0-MILESTONE-AUDIT.md`
**Success Criteria** (what must be TRUE):
  1. revenuecat_id is set on User records during registration (or webhook lookup uses user.id directly)
  2. VITE_REVENUECAT_WEB_API_KEY documented in clients/vue/.env.example
  3. Axios interceptor handles 403 with redirect field by navigating to /upgrade
  4. Push notification deep link targets a valid route (dashboard or documented extension point)
  5. GenerationCompletedPush notification via() includes FCM channel when credentials configured
  6. Private channel auth explicitly uses guards:['sanctum']
  7. All integration checker findings resolved or documented as accepted
**Plans:** 1/1 plans complete

Plans:
- [x] 17-01-PLAN.md — Fix all 7 tech debt items (backend + frontend integration gaps)

### Phase 18: Mobile App Store Readiness

**Goal:** Implement the P0 and P1 mobile app features from the feature gap analysis — ToS/privacy acceptance, restore purchases, keyboard handling, error tracking (Sentry), onboarding flow skeleton, bottom tab navigation, splash-to-auth routing, skeleton loading screens, offline banner, and in-app support contact
**Depends on:** Phase 17
**Source:** `docs/MOBILE-APP-FEATURE-GAP-ANALYSIS.md` (P0 + P1 priorities)
**Success Criteria** (what must be TRUE):
  1. Registration form includes ToS/privacy policy acceptance checkbox with accepted_tos_at timestamp
  2. Restore Purchases button exists on Upgrade page calling RC restorePurchases()
  3. @capacitor/keyboard plugin installed with keyboard-aware scroll on all forms
  4. Sentry configured for both Laravel backend and Vue frontend with source maps
  5. Onboarding flow skeleton exists (3-5 swipeable screens, hasCompletedOnboarding flag, router guard, skip affordance)
  6. Bottom tab navigation component renders on mobile authenticated screens
  7. Splash screen holds until auth hydration completes, routes to correct landing
  8. Skeleton loading components exist and are applied to dashboard/settings/upgrade
  9. Offline banner displays when network is lost and auto-dismisses on reconnect
  10. Help & Support section in settings with contact form or email link
**Plans:** 4/4 plans complete

Plans:
- [x] 18-01-PLAN.md — Backend: app_settings table, config endpoint, Filament admin, ToS on registration
- [x] 18-02-PLAN.md — Mobile polish: keyboard handling, offline banner, skeleton screens, restore purchases
- [x] 18-03-PLAN.md — Navigation + onboarding: bottom tabs, onboarding flow, splash routing
- [x] 18-04-PLAN.md — Config integration: config store, ToS checkbox, help section, re-acceptance

### Phase 19: Feature Toggle: Paid Mode Gate

**Goal:** Server-side feature flag (PAID_MODE_ENABLED) that controls whether the app operates in paid mode — when disabled, all monetization surfaces are hidden/bypassed; when enabled, existing paywall/subscription logic activates. Single artisan command flips the toggle.
**Depends on:** Phase 18
**Success Criteria** (what must be TRUE):
  1. PAID_MODE_ENABLED=false in .env disables all subscription enforcement and hides upgrade/billing UI
  2. PAID_MODE_ENABLED=true re-enables all existing subscription behavior (middleware, UI, route guards)
  3. EnsureUserIsEntitled middleware is a no-op when paid_mode is false (all authenticated users pass)
  4. GET /api/v1/config returns paid_mode status (public endpoint, no auth required)
  5. Client hides Upgrade nav item and BillingSection when paid_mode is false
  6. Router guard redirects paid-mode-only routes to /dashboard when paid_mode is false
  7. Artisan commands (paid:enable / paid:disable) toggle the flag and clear config cache
  8. Server-side enforcement is the source of truth — client-side cannot bypass
**Plans:** 1/1 plans complete

Plans:
- [x] 19-01-PLAN.md — Backend config + middleware bypass + artisan commands + config endpoint + client nav/routing/settings gating + tests
