---
gsd_state_version: 1.0
milestone: v1.0
milestone_name: milestone
status: executing
stopped_at: Phase 18 context gathered
last_updated: "2026-04-04T18:02:01.427Z"
last_activity: 2026-04-04
progress:
  total_phases: 20
  completed_phases: 20
  total_plans: 52
  completed_plans: 52
  percent: 0
---

# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-04-02)

**Core value:** A developer can clone, run `saas:install`, and have a fully working foundation (auth, subscriptions, storage, real-time) running locally in under 30 minutes.
**Current focus:** Phase 19 — feature-toggle-paid-mode-gate

## Current Position

Phase: 19
Plan: Not started
Status: Executing Phase 19
Last activity: 2026-04-04

Progress: [░░░░░░░░░░] 0% (Phase 1 planned, not yet executed)

## Performance Metrics

**Velocity:**

- Total plans completed: 0
- Average duration: -
- Total execution time: 0 hours

**By Phase:**

| Phase | Plans | Total | Avg/Plan |
|-------|-------|-------|----------|
| - | - | - | - |

**Recent Trend:**

- Last 5 plans: -
- Trend: -

*Updated after each plan completion*
| Phase 01-laravel-foundation P01 | 10 | 3 tasks | 8 files |
| Phase 01-laravel-foundation P02 | 7 | 3 tasks | 2 files |
| Phase 01-laravel-foundation P03 | 2 | 4 tasks | 12 files |
| Phase 02-vue-spa-shell P01 | 8 | 2 tasks | 60 files |
| Phase 02-vue-spa-shell P02 | 2 | 2 tasks | 13 files |
| Phase 02-vue-spa-shell P03 | 7 | 2 tasks | 11 files |
| Phase 02.1-project-restructure-https-dev-domains P01 | 2 | 4 tasks | 155 files |
| Phase 02.1-project-restructure-https-dev-domains P02 | 3 | 5 tasks | 9 files |
| Phase 02.1-project-restructure-https-dev-domains P03 | 8 | 5 tasks | 7 files |
| Phase 03-account-settings P01 | 160 | 4 tasks | 13 files |
| Phase 03-account-settings P02 | 4 | 3 tasks | 11 files |
| Phase 04-subscriptions-backend P01 | 25 | 3 tasks | 8 files |
| Phase 04-subscriptions-backend P02 | 12 | 5 tasks | 7 files |
| Phase 04-subscriptions-backend P03 | 15 | 3 tasks | 3 files |
| Phase 05-subscriptions-frontend P01 | 8 | 2 tasks | 7 files |
| Phase 05-subscriptions-frontend P02 | 1 | 1 tasks | 4 files |
| Phase 13-security-hardening P03 | 2 | 2 tasks | 7 files |
| Phase 14-correctness-fixes P03 | 5 | 2 tasks | 4 files |
| Phase 14 P01 | 2 | 2 tasks | 6 files |
| Phase 14 P02 | 3 | 2 tasks | 4 files |
| Phase 15 P02 | 15 | 1 tasks | 1 files |
| Phase 15 P01 | 15 | 2 tasks | 10 files |
| Phase 15 P01 | 15 | 2 tasks | 10 files |
| Phase 15-test-quality-and-coverage P03 | 25 | 2 tasks | 12 files |
| Phase 16-polish-and-template-readiness P03 | 10 | 1 tasks | 4 files |
| Phase 16-polish-and-template-readiness P02 | 3 | 2 tasks | 11 files |
| Phase 16-polish-and-template-readiness P01 | 15 | 2 tasks | 14 files |
| Phase 17-integration-tech-debt-closure P01 | 15 | 2 tasks | 9 files |

## Accumulated Context

### Decisions

Decisions are logged in PROJECT.md Key Decisions table.
Recent decisions affecting current work:

- No Inertia.js: pure API + Vue SPA = one codebase for web and mobile (Capacitor)
- No Laravel Cashier: RevenueCat abstracts all payment surfaces (App Store, Play Store, Stripe)
- Filament isolated to /admin: avoids Livewire/Vue paradigm conflict in customer-facing UI
- [Phase 01-laravel-foundation]: Sail uses compose.yaml (Laravel 11 standard); token-only Sanctum auth; QUEUE_CONNECTION=sync for Phase 1
- [Phase 01-laravel-foundation]: MustVerifyEmail and HasApiTokens on User model — email verification gate and Sanctum token auth are model-level concerns
- [Phase 01-laravel-foundation]: Single-action invokable auth controllers under Api\V1\Auth namespace; routes versioned under /api/v1
- [Phase 01-laravel-foundation]: Login returns 403 (not 401) for unverified email; ForgotPassword always 200 to prevent enumeration; password reset revokes all tokens
- [Phase 02-vue-spa-shell]: shadcn-vue CLI failed framework detection; all 8 components installed manually from official source
- [Phase 02-vue-spa-shell]: laravel-vite-plugin removed — SPA uses standalone Vite with /api proxy
- [Phase 02-vue-spa-shell]: window.location.href used in 401 interceptor (not router.push) to avoid circular import between axios and router/store
- [Phase 02-vue-spa-shell]: isAuthenticated computed as !!token && !!user — both must exist for true auth (token alone is insufficient)
- [Phase 02-vue-spa-shell]: App.vue uses computed layout component (route.meta.layout) — no global registration needed
- [Phase 02-vue-spa-shell]: AppSidebar uses static iconMap Record to resolve lucide icon names — keeps nav.config.ts purely data-driven
- [Phase 02-vue-spa-shell]: ForgotPassword hides form after success, shows in-place message — matches backend always-200 pattern
- [Phase quick]: RevenueCat Web Billing (presentPaywall + managementUrl) confirmed as the web checkout and billing portal approach for Phase 5
- [Phase 02.1-project-restructure-https-dev-domains]: git mv used for all tracked file moves to preserve blame/log history across relocated Laravel and Vue files
- [Phase 02.1-project-restructure-https-dev-domains]: Monorepo layout: backend/ for Laravel, clients/vue/ for Vue SPA, clients/react/ for React — each with its own .gitignore
- [Phase 02.1-project-restructure-https-dev-domains]: Caddy serves HTTPS with auto_https off and mkcert certs; WebSocket matchers enable Vite HMR through HTTPS proxy
- [Phase 02.1-project-restructure-https-dev-domains]: SESSION_DOMAIN=.saas.test allows shared cookies across all .saas.test subdomains
- [Phase 02.1-project-restructure-https-dev-domains]: Vite proxy targets nginx:80 internally; Caddy handles HTTPS termination; HMR via wss through Caddy port 443
- [Phase 02.1-project-restructure-https-dev-domains]: VITE_API_URL env var: empty in dev (Vite proxy) → https://api.saas.test/api/v1 in production
- [Phase 03-account-settings]: pending_email uniqueness checks both users.email and users.pending_email; anonymous notifiable sends to pending email; pending-email.verify route outside auth:sanctum group
- [Phase 03-account-settings]: DeleteAccountModal uses v-if on password input to prevent password manager prefill (D-06)
- [Phase 04-subscriptions-backend]: Horizon supervisor named supervisor-webhooks for webhook queue processing with tries:3 and timeout:60
- [Phase 04-subscriptions-backend]: RevenueCat entitlement mapping uses semantic keys (premium) resolved to RC entitlement IDs via env vars — no code changes needed per environment
- [Phase 04-subscriptions-backend]: webhook_events.event_id unique index is the idempotency key for RC webhook deduplication
- [Phase 04-subscriptions-backend]: RevenueCatWebhookController uses Authorization header comparison (not HMAC) — matches RC's simple shared secret approach
- [Phase 04-subscriptions-backend]: ProcessRevenueCatWebhook implements both DB idempotency (unique event_id) and ShouldBeUnique job dedup for defense-in-depth
- [Phase 04-subscriptions-backend]: verifyAndSyncSubscription called after every webhook event — RC REST API is source of truth for subscription state reconciliation
- [Phase 04-subscriptions-backend]: EnsureUserIsEntitled returns 401 defensively for null user; 403 includes redirect:/upgrade for SPA Axios interceptor (D-12); any-of entitlement logic via foreach (D-13)
- [Phase 05-subscriptions-frontend]: RC SDK configured lazily in router guard after auth hydration — appUserId only known at navigation time
- [Phase 05-subscriptions-frontend]: RC plugin uses plain exported functions (not Vue plugin object) — no install lifecycle needed for stateless config helpers
- [Phase 05-subscriptions-frontend]: Paywall container passed as htmlTarget to presentPaywall — RC renders inside Vue-managed div
- [Phase 05-subscriptions-frontend]: BillingSection renders two states conditionally on subscriptionStore.isSubscribed
- [Phase 13-security-hardening]: safeRedirect exported from router/index.ts so all redirect consumers share a single validated helper
- [Phase 13-security-hardening]: Caddy security_headers defined as a snippet imported in all 4 HTTPS site blocks; :8080 mobile dev block excluded
- [Phase 13-security-hardening]: REVERB_ALLOWED_ORIGINS uses array_filter(explode(...)) for comma-separated env-driven origin restriction
- [Phase 13-security-hardening]: SVG excluded from allowed_mimes with comment explaining XSS risk
- [Phase 14-correctness-fixes]: Redis healthcheck updated with -a flag to authenticate against requirepass
- [Phase 14]: ResendEmailVerificationController uses anti-enumeration pattern (always 200) for unauthenticated requests
- [Phase 14]: Resend route placed inside auth prefix group but outside auth:sanctum — works without token
- [Phase 14-02]: updateEchoAuth called after login token set; deleteAccount mirrors logout cleanup; 401 uses lazy router.push; push listeners stored for cleanup
- [Phase 15]: Tests call app()->call([$job, 'handle']) rather than dispatch() — executes real business logic synchronously without Queue::fake
- [Phase 15]: emptySubscriberResponse used for EXPIRATION and SUBSCRIPTION_PAUSED so verifyAndSyncSubscription does not overwrite handler DB state
- [Phase 15]: Notification::assertSentOnDemand used for on-demand notifications (not assertSentTo) — controller sends to anonymous notifiable, not a model
- [Phase 15-01]: VerifyPendingEmailController test uses get() not getJson() for the redirect response — JSON header changes assertRedirect behavior
- [Phase 15-test-quality-and-coverage]: Banned user login test uses User::factory()->banned() state (already existed in UserFactory)
- [Phase 15-test-quality-and-coverage]: Expired token test manipulates password_reset_tokens.created_at in DB to simulate past expiry
- [Phase 15-test-quality-and-coverage]: Wrong password on delete returns 422 (not 403) because DeleteAccountRequest uses current_password validation rule
- [Phase 16-polish-and-template-readiness]: Linux mkcert install uses apt-get for libnss3-tools then downloads binary from GitHub releases; macOS-only security add-trusted-cert guarded with OSTYPE darwin check
- [Phase 16-polish-and-template-readiness]: useFormErrors composable returns errors, formError, clearErrors, handleError — login preserves special 403 unverified email message via local wrapper
- [Phase 16-polish-and-template-readiness]: SubscriptionState type deleted — not imported by subscription store or any other file
- [Phase 16-polish-and-template-readiness]: Subscription status/store/period modeled as PHP backed string enums; Eloquent enum casts handle serialization transparently
- [Phase 17-integration-tech-debt-closure]: revenuecat_id set to (string) user.id on registration via two-step create+update
- [Phase 17-integration-tech-debt-closure]: period_type lowercased before persisting — RC sends uppercase, SubscriptionPeriod enum expects lowercase
- [Phase 17-integration-tech-debt-closure]: Axios 403 interceptor validates redirect.startsWith('/') to prevent open redirect

### Roadmap Evolution

- Phase 02.1 inserted after Phase 2: Project Restructure & HTTPS Dev Domains (URGENT) — moves Laravel to backend/, Vue to clients/vue/, adds Caddy reverse proxy with mkcert SSL for api.saas.test / vue.saas.test / react.saas.test
- Phase 13 added: Security Hardening — remediate CRITICAL/HIGH security findings from tech lead review
- Phase 14 added: Correctness Fixes — fix functional bugs and correctness issues from tech lead review
- Phase 15 added: Test Quality and Coverage — eliminate fake tests, add missing coverage from tech lead review
- Phase 16 added: Polish and Template Readiness — clean up MEDIUM/LOW findings for template distribution
- Phase 17 added: Integration & Tech Debt Closure — fix 7 tech debt items from v1.0 milestone audit
- Phase 18 added: Mobile App Store Readiness — P0+P1 mobile features from gap analysis (ToS, restore purchases, keyboard, Sentry, onboarding, bottom tabs, splash, skeletons, offline, support)
- Phase 19 added: Feature Toggle: Paid Mode Gate — restored from old Phase 17 (PAID_MODE_ENABLED flag, middleware bypass, config endpoint, artisan commands)

### Pending Todos

None yet.

### Blockers/Concerns

None active.

### Quick Tasks Completed

| # | Description | Date | Commit | Directory |
|---|-------------|------|--------|-----------|
| 260402-k1r | Update planning docs to reflect RevenueCat Web Billing instead of Stripe | 2026-04-02 | 38ad173 | [260402-k1r-update-planning-docs-to-reflect-revenuec](./quick/260402-k1r-update-planning-docs-to-reflect-revenuec/) |

## Session Continuity

Last session: 2026-04-04T15:14:45.915Z
Stopped at: Phase 18 context gathered
Resume file: .planning/phases/18-mobile-app-store-readiness/18-CONTEXT.md
