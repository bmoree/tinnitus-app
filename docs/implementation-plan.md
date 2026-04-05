# SaaS Starter — Build Phases

**Version:** 0.2 | **Status:** Draft | **Date:** March 2026

Guiding principle: each phase produces something usable, not just scaffolding.

---

## Phase 1 — Foundation (Auth)

**Goal:** Laravel API running locally with auth and a working Vue SPA shell.

### Backend
- Laravel 11 project setup, Sanctum configured
- `users` table migration with starter fields
- Auth API endpoints: register, verify email, login, logout, password reset
- Queued verification and password reset emails

### Frontend
- Vue 3 + Vue Router + Axios client
- Axios interceptors: auth headers, 401 → redirect to login
- Route guards: auth guard
- Base UI components: Button, Input, Card, Toast, Modal, Badge
- Pages: login, register, forgot password, reset password, verify email
- Empty dashboard shell
- Account settings: name, email, password, delete account

### DX
- `.env.example` with auth variables documented
- `saas:install` basic version: key, migrate, superadmin prompt

**Milestone:** Register → verify email → log in → see dashboard. Nothing more.

---

## Phase 2 — Subscriptions

**Goal:** RevenueCat integrated end-to-end on web. A user can subscribe and access gated content.

### Backend
- `plans.php` config structure defined
- `subscriptions` table migration
- `RevenueCatService`: webhook ingestion, signature verification, entitlement mapping
- Webhook handlers: `INITIAL_PURCHASE`, `RENEWAL`, `CANCELLATION`, `EXPIRATION`
- `HasActiveSubscription` middleware
- Subscription fields on `User`: `is_subscribed`, `plan`, `trial_ends_at`, `expires_at`
- Filament superadmin: user list, subscription override, impersonation, ban

### Frontend
- Subscription guard on protected routes
- Upgrade / pricing page
- Stripe web checkout flow via RevenueCat
- Account settings: billing portal link

**Milestone:** Unsubscribed user hits gated route → redirected to upgrade. Subscribed user accesses freely. Superadmin can override.

---

## Phase 3 — File Storage

**Goal:** DigitalOcean Spaces wired up, files uploadable and securely served.

### Backend
- Laravel filesystem configured: S3 driver → DO Spaces
- `StorageService`: upload, signed URL generation, deletion
- Reusable file upload API endpoint with validation
- User deletion observer: cascade file cleanup
- CDN endpoint configurable via `.env`

### Frontend
- File upload component (reusable)
- Signed URL consumption pattern

**Milestone:** File uploaded via API → stored in DO Spaces → served via signed CDN URL → cleaned up on user deletion.

---

## Phase 4 — Async AI Jobs + Real-Time (WebSockets)

**Goal:** Reusable generation pipeline with real-time push. No polling.

### Backend — Jobs
- `generations` table: `id`, `user_id`, `status`, `result_url`, `error`, `timestamps`
- `GenerationJob` base class: third-party API call, retry logic, result stored to DO Spaces
- `GenerationStarted`, `GenerationCompleted`, `GenerationFailed` broadcast events
- Failed job handling: auto-retry (3x), then `GenerationFailed` event
- `GET /api/v1/generations/{id}` status endpoint

### Backend — WebSockets (Reverb)
- Reverb installed and configured
- Reverb running as Forge daemon
- Private channel auth: `user.{id}` — authenticated users only, own channel only
- Presence channel scaffold: `{product}.session.{id}` — for multi-user products
- Broadcasting wired into `GenerationJob` events
- Filament: generation history per user, failed job dashboard

### Frontend
- Laravel Echo + Pusher JS configured, pointing to Reverb
- `useChannel(channelName)` composable: subscribe, listen, cleanup on unmount
- `usePresenceChannel` composable: join/leave/member list
- `useGeneration(jobId)` composable: listens to Reverb, replaces polling
- Toast notification wired to `GenerationCompleted` out of the box
- Single polling fallback: triggered if WebSocket connection drops

### Full async + real-time flow
```
User triggers generation
        ↓
POST /api/v1/generate
        ↓
GenerationJob dispatched → Horizon queue
        ↓
Reverb broadcasts GenerationStarted → UI: "processing..."
        ↓
Job calls ElevenLabs / OpenAI
        ↓
Result stored to DO Spaces
        ↓
Reverb broadcasts GenerationCompleted → UI: result appears
        ↓
(fallback: if WS drops, useGeneration polls once as safety net)
```

**Milestone:** Job queued → result appears in UI in real-time, no refresh. Roundtable persona responses can stream as they arrive.

---

## Phase 5 — Mobile (Capacitor)

**Goal:** Same Vue SPA running as native iOS/Android app.

### Setup
- Capacitor installed and configured
- `capacitor.config.ts`: app ID, server URL per environment
- `vite.config.ts` build targets: web vs mobile
- `npm run build:mobile` script documented

### Native bridge utilities
- Safe area insets
- Status bar configuration
- Hardware back button (Android)
- Network connectivity detection (triggers WS polling fallback)

### Push notifications
- Capacitor FCM plugin configured
- FCM token registration: `POST /api/v1/notifications/register-token`
- Push notification dispatched on `GenerationCompleted`
- Notification payload: deep link to result

### Testing
- Verified on iOS Simulator + Android Emulator
- Auth, subscriptions, generation status, WebSocket all tested on both platforms

**Milestone:** App installs on iOS and Android. Full starter feature set works natively. Push notification received on generation complete.

---

## Phase 6 — Hardening & DX

**Goal:** Production-ready, handoff-quality template a new developer can use in under 30 minutes.

### `saas:install` finalised
- All steps: key, migrate, seed plans, create superadmin, publish Filament, storage link
- Idempotent: safe to run multiple times
- Optional demo user seed for local development
- Fail-fast on missing required `.env` variables

### Documentation
- `README.md`: full setup guide, build targets, Forge deployment checklist
- `.env.example`: every variable documented with description and example
- `docs/STARTER_IMPROVEMENTS.md`: template for logging learnings per product
- `docs/PRD.md`, `docs/BUILD_PHASES.md`, `docs/TESTING.md`: included in repo

### Tests
- Full test suite passing (see `TESTING.md`)
- Forge deployment script documented and tested
- Zero-downtime deploy verified

**Milestone:** Clone → `saas:install` → running in under 30 minutes. All starter features verified in production on Forge.

---

## Parallel build strategy

Phases 1 and 2 unlock **Roundtable** immediately — it needs neither file storage, async jobs, nor mobile. You can start building Roundtable's product logic on top of Phase 2 while continuing to build Phases 3–5 in the starter in parallel. The starter earns its keep from day one.

| Phase | Unlocks |
|---|---|
| 1 + 2 | Roundtable (web, subscriptions) |
| 3 + 4 | Audiobook Generator (audio gen, real-time) |
| 5 | Tinnitus Generator (mobile, push notifications) |
| 6 | All products — production hardened |