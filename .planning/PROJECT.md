# SaaS Starter (B2C)

## What This Is

A lightweight GitHub template repository for bootstrapping independent B2C SaaS products — web and mobile — without prescribing business logic. Built on Laravel 11 + Vue 3 SPA + Capacitor, it provides auth, subscriptions (RevenueCat), file storage (DigitalOcean Spaces), async AI job pipeline, real-time WebSockets (Reverb), and a Filament superadmin panel out of the box. Each product clones the template and builds on top independently — no shared infrastructure dependencies.

## Core Value

A developer can clone, run `saas:install`, and have a fully working foundation (auth, subscriptions, storage, real-time) running locally in under 30 minutes.

## Requirements

### Validated

**Authentication (Phase 1)**
- [x] User can register with email and password — Validated in Phase 1: Laravel Foundation
- [x] User receives verification email and must verify before accessing the app — Validated in Phase 1: Laravel Foundation
- [x] User can log in and stay logged in across sessions (Sanctum token) — Validated in Phase 1: Laravel Foundation
- [x] User can log out, revoking their token — Validated in Phase 1: Laravel Foundation
- [x] User can reset password via email link — Validated in Phase 1: Laravel Foundation

**Dev Environment (Phase 1)**
- [x] Single-command dev environment (Sail: pgsql, redis, mailpit, meilisearch) — Validated in Phase 1: Laravel Foundation

### Active

**Authentication**
- [ ] User can update name, email, and password in account settings
- [ ] User can update name, email, and password in account settings (Phase 3)
- [ ] User can delete their own account (Phase 3)

**Subscriptions & Entitlements**
- [ ] Plans are defined in `config/plans.php` and seeded by `saas:install`
- [ ] RevenueCat webhook ingestion (INITIAL_PURCHASE, RENEWAL, CANCELLATION, EXPIRATION) syncs subscription state to `subscriptions` table
- [ ] `HasActiveSubscription` middleware gates premium routes
- [ ] User model exposes `is_subscribed`, `plan`, `trial_ends_at`, `expires_at`
- [ ] Trial and grace period are configurable per plan
- [ ] Unsubscribed user visiting a gated route is redirected to the upgrade page
- [ ] Web billing portal accessible via RevenueCat customer portal (managementUrl)
- [ ] One-time purchase support via RevenueCat non-subscription products

**Superadmin Panel (Filament)**
- [ ] Superadmin can view, search, and filter user list
- [ ] Superadmin can override a user's subscription status
- [ ] Superadmin can impersonate a user
- [ ] Superadmin can ban or suspend a user
- [ ] Superadmin can view generation history per user
- [ ] Superadmin can view queue and failed job dashboard
- [ ] Non-superadmin cannot access `/admin`

**File Storage**
- [ ] Files are uploaded via API and stored in DigitalOcean Spaces (S3 driver)
- [ ] Signed URLs are generated for secure file access
- [ ] CDN endpoint is configurable via `.env`
- [ ] All user files are deleted when a user deletes their account (observer)

**Async AI Job Pipeline**
- [ ] `generations` table tracks job state (pending → processing → completed / failed)
- [ ] `GenerationJob` base class handles third-party API call, retry logic (3x), and result storage to DO Spaces
- [ ] `GenerationStarted`, `GenerationCompleted`, `GenerationFailed` events broadcast via Reverb
- [ ] `GET /api/v1/generations/{id}` returns status for the authenticated user's own generation
- [ ] User cannot view another user's generation record

**WebSockets (Reverb)**
- [ ] Reverb server configured and runs as a Forge daemon
- [ ] Private channel `user.{id}` — authenticated users can only subscribe to their own channel
- [ ] Presence channel scaffold `{product}.session.{id}` for multi-user products
- [ ] `useChannel` Vue composable: subscribe, listen, cleanup on unmount
- [ ] `usePresenceChannel` Vue composable: join/leave/member list
- [ ] `useGeneration` Vue composable: listens to Reverb, replaces polling; single poll fallback if WS drops
- [ ] Toast notification wired to `GenerationCompleted` out of the box

**Vue SPA Shell**
- [ ] Auth pages: login, register, forgot password, reset password, verify email
- [ ] Empty dashboard shell (per-product placeholder)
- [ ] Upgrade / pricing page
- [ ] Account settings: name, email, password, delete account, billing portal link
- [ ] Sidebar + mobile nav shell
- [ ] Axios client with interceptors (auth headers, 401 → redirect to login)
- [ ] Route guards: auth guard, subscription guard
- [ ] shadcn-style base components: Button, Input, Card, Toast, Modal, Badge
- [ ] FCM push notification bridge

**Mobile (Capacitor)**
- [ ] Capacitor configured — same Vue SPA runs as iOS and Android app
- [ ] Safe area insets, status bar config, hardware back button (Android)
- [ ] Network connectivity detection (triggers WS polling fallback)
- [ ] FCM token registration: `POST /api/v1/notifications/register-token`
- [ ] Push notification dispatched on `GenerationCompleted` with deep link to result
- [ ] `npm run build:mobile` script documented and working

**Developer Experience**
- [ ] `saas:install` command: generates app key, runs migrations, seeds plans, creates superadmin, publishes Filament assets, storage symlink, optional demo user
- [ ] `saas:install` is idempotent and fails fast on missing required `.env` variables
- [ ] `.env.example` documents every variable with description and example
- [ ] `README.md` covers full setup, build targets, and Forge deployment checklist
- [ ] New product running locally in under 30 minutes from clone

**Test Infrastructure**
- [ ] PHPUnit feature and unit suites configured
- [ ] Factories: `UserFactory` (subscribed, unsubscribed, on_trial, expired), `GenerationFactory` (pending, processing, completed, failed)
- [ ] `RevenueCatFake` and `StorageFake` for isolated tests
- [ ] Vitest + Vue Test Utils configured for Vue component tests
- [ ] Playwright configured for E2E (Chromium + Firefox)

### Out of Scope

- **Business logic** — Infrastructure only; product logic lives in `{ProductName}/` namespaces per product
- **Multi-tenancy** — Not needed; each product is a standalone clone
- **Social / OAuth login** — Per product if needed
- **Two-factor authentication** — Per product if needed
- **i18n / localisation** — Per product if needed
- **Credits / usage-based billing** — Per product if needed
- **CI/CD pipelines** — Per product; GitHub Actions stub included but not wired
- **Landing pages** — Per product
- **Role management (Filament)** — Superadmin only; roles are a product concern
- **Composer package extraction** — Only warranted at 5+ products with proven patterns

## Context

**Target products that will validate this starter:**
- **Roundtable** — multi-persona AI deliberation (web-first, high retention). Unlocked after Phase 1+2.
- **Audiobook Generator** — AI-generated audiobooks for parents (web + mobile). Unlocked after Phase 3+4.
- **Tinnitus Audio Generator** — personalised relief audio (web + mobile, high retention). Unlocked after Phase 5.

**Build strategy:** Phases 1+2 immediately unblock Roundtable. Product logic can be layered on top of the starter while Phases 3–5 continue in parallel. The starter earns its keep from Phase 2 onward.

**Parallel build assumption:** Product controllers live in `app/Http/Controllers/Api/V1/{ProductName}/`. Products extend starter services via composition, never edit starter files. Laravel events/observers are the extension points.

## Constraints

- **Tech stack**: Laravel 11 + PHP 8.3+, Vue 3 (Composition API), Capacitor — no Inertia.js (breaks Capacitor compatibility), no Laravel Cashier (web-only; RevenueCat abstracts all payment surfaces)
- **Deployment**: Laravel Forge — Reverb runs as a Forge daemon, Redis required for Horizon and Reverb pub/sub
- **Storage**: DigitalOcean Spaces (S3-compatible) — Laravel `Storage` facade works without custom drivers
- **Subscriptions**: RevenueCat only — abstracts App Store, Play Store, and Stripe behind a single entitlements API
- **Admin panel**: Filament isolated to `/admin` — no customer-facing UI touches Filament; avoids Livewire/Vue paradigm conflict

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| No Inertia.js | Server-driven; cannot be reused with Capacitor. Pure API + Vue SPA = one codebase for web and mobile. | — Pending |
| No Laravel Cashier | Web-only Stripe. RevenueCat abstracts all payment surfaces for global B2C with app store distribution. | — Pending |
| RevenueCat for subscriptions | Single entitlements API across App Store, Play Store, and Stripe. | Confirmed — Web Billing (presentPaywall + managementUrl) |
| Laravel Reverb for WebSockets | First-party, runs on Forge server — no external service or extra infra cost. Redis (already required for Horizon) doubles as pub/sub backend. | — Pending |
| Horizon included (not optional) | Redis already required for Reverb; Horizon adds async AI job management and monitoring at no extra infrastructure cost. | — Pending |
| Filament for superadmin only | Avoids Livewire/Vue paradigm conflict in customer-facing UI. Isolated at `/admin`. | — Pending |
| DigitalOcean Spaces | S3-compatible — native Laravel `Storage` facade, cheap, signed URLs built in. | — Pending |
| Pinia for Vue state | Recommended over composables-only for cross-component state sharing (auth, subscription state). To be confirmed during Phase 1. | — Pending |
| FCM directly (not OneSignal) | Capacitor FCM plugin is first-party; avoids third-party dependency for push. To be confirmed during Phase 5. | — Pending |

## Evolution

This document evolves at phase transitions and milestone boundaries.

**After each phase transition** (via `/gsd:transition`):
1. Requirements invalidated? → Move to Out of Scope with reason
2. Requirements validated? → Move to Validated with phase reference
3. New requirements emerged? → Add to Active
4. Decisions to log? → Add to Key Decisions
5. "What This Is" still accurate? → Update if drifted

**After each milestone** (via `/gsd:complete-milestone`):
1. Full review of all sections
2. Core Value check — still the right priority?
3. Audit Out of Scope — reasons still valid?
4. Update Context with current state

---
*Last updated: 2026-04-02 after Phase 1 completion*
