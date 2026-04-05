# SaaS Starter — Product Requirements Document

**Version:** 0.2 | **Status:** Draft | **Author:** Bob | **Date:** March 2026

---

## 1. Purpose & Goals

A lightweight GitHub template repository for bootstrapping multiple independent B2C SaaS products — web and mobile — without prescribing business logic. Each product clones the template and builds on top independently.

**Target products validating this starter:**
- **Roundtable** — multi-persona AI deliberation (web-first, high retention)
- **Audiobook Generator** — AI-generated audiobooks for parents (web + mobile)
- **Tinnitus Audio Generator** — personalised relief audio (web + mobile, high retention)

**Success criteria:**
- New product scaffolded and running locally in under 30 minutes
- Auth, subscriptions, file storage, WebSockets, and superadmin work out of the box
- Same Vue SPA runs as web app and Capacitor-wrapped iOS/Android app
- Each product reaches production independently with zero shared infrastructure dependencies

---

## 2. Scope

### In scope
- User authentication (register, verify, login, password reset)
- Subscription and entitlement management via RevenueCat
- File storage via DigitalOcean Spaces (S3-compatible)
- Async AI job pattern (queue → third-party API → store → notify)
- Real-time push via Laravel Reverb (WebSockets)
- Superadmin panel (Filament, internal ops only)
- Vue 3 SPA with Tailwind + shadcn-style component shell
- Capacitor build configuration (iOS + Android)
- One-command local bootstrap (`saas:install`)
- Forge-ready deployment configuration

### Out of scope
- Business logic (infrastructure only, not a product)
- Multi-tenancy
- i18n / localisation
- Social login / OAuth
- Two-factor authentication
- CI/CD pipelines (left per product)
- Landing pages (left per product)
- Credits / usage-based billing (left per product if needed)

---

## 3. Technical Architecture

### 3.1 Stack

| Layer | Technology | Rationale |
|---|---|---|
| Backend | Laravel 11+ (PHP 8.3+) | Mature, Forge-native, strong ecosystem |
| API auth | Laravel Sanctum | Token auth, SPA + Capacitor mobile |
| Admin panel | Filament 3 | Internal ops only, isolated from product UI |
| Frontend | Vue 3 (Composition API) | Flexible, no Inertia lock-in, Capacitor-compatible |
| Routing | Vue Router | Required for SPA + mobile parity |
| UI layer | Tailwind CSS + shadcn-style components | Fast, consistent UI across products |
| HTTP client | Axios | Interceptors for auth headers + 401 handling |
| Mobile | Capacitor | Wraps Vue SPA — no separate mobile codebase |
| Subscriptions | RevenueCat | Abstracts App Store, Play Store, and Stripe web |
| Web payments | Stripe (via RevenueCat) | RevenueCat manages Stripe as web payment source |
| File storage | DigitalOcean Spaces (S3-compatible) | Cheap, Laravel S3 driver works natively |
| WebSockets | Laravel Reverb | First-party, runs on Forge server, no external service |
| WS client | Laravel Echo + Pusher JS | Official Echo client, works with Reverb out of the box |
| Queue | Laravel Horizon + Redis | Async AI jobs, webhook processing, mail |
| Deployment | Laravel Forge | Server provisioning, zero-downtime deploys |
| Database | MySQL or PostgreSQL | Developer's choice, migrations support both |

### 3.2 Key architectural decisions

**No Inertia.js.** Inertia is server-driven and cannot be reused with Capacitor. Pure API + Vue SPA = one codebase for web and mobile.

**No Laravel Cashier.** Cashier handles web-only Stripe. RevenueCat abstracts all payment surfaces behind a single entitlements API. Essential for global B2C with app store distribution.

**Filament isolated to superadmin.** Lives at `/admin` only. No customer-facing UI touches Filament, avoiding Livewire/Vue paradigm conflict.

**Async AI job pattern included.** Two of three target products require queued third-party AI API calls. A reusable `GenerationJob` base class is included so each product extends rather than reinvents.

**Reverb for WebSockets.** Replaces polling for generation status and enables real-time streaming for products like Roundtable. Runs on the same Forge server as the app — no external service, no extra infrastructure cost. Redis (already required for Horizon) doubles as Reverb's pub/sub backend.

**DigitalOcean Spaces for storage.** S3-compatible, so Laravel's `Storage` facade works without custom drivers. Signed URLs for secure audio file delivery included.

### 3.3 Business logic strategy

The starter is infrastructure, not a product. Business logic for each product is added alongside — never replacing — starter code:

- Product API controllers go in `app/Http/Controllers/Api/V1/{ProductName}/`
- Product models live alongside starter models in `app/Models/`
- Product services extend or compose starter services, never edit them
- Hooks into starter behaviour use Laravel events and observers — not modifications to starter files
- The starter is a cookie cutter: press it once, the cookie is its own thing

**Composer package extraction:** Only warranted at 5+ products with proven shared patterns. Migration is always optional — existing products can remain on their standalone starter clone indefinitely.

### 3.4 System architecture
```
┌──────────────────────────────────────────────┐
│              Laravel Application              │
│                                              │
│  ┌──────────┐  ┌──────────┐  ┌────────────┐  │
│  │ Sanctum  │  │ Filament │  │  Horizon   │  │
│  │ API auth │  │ /admin   │  │ + Redis    │  │
│  └──────────┘  └──────────┘  └────────────┘  │
│                                              │
│  ┌──────────┐  ┌──────────────────────────┐  │
│  │  Reverb  │  │     /api/v1 routes       │  │
│  │    WS    │  └──────────────────────────┘  │
│  └──────────┘                                │
└───────────────────┬──────────────────────────┘
                    │
        ┌───────────┴────────────┐
        │                        │
 ┌──────▼──────┐         ┌───────▼──────┐
 │  Vue SPA    │         │  Vue SPA     │
 │  Browser    │         │  + Capacitor │
 │  (web)      │         │  iOS/Android │
 └─────────────┘         └──────────────┘
        │                        │
        └───────────┬────────────┘
                    │
         ┌──────────▼──────────┐
         │     RevenueCat      │
         └──────────┬──────────┘
         ┌──────────▼──────────┐
         │  Stripe / App Store │
         │  / Play Store       │
         └─────────────────────┘

Async + real-time flow:
User triggers → Job queued → Reverb: GenerationStarted
→ Third-party API → Result to DO Spaces
→ Reverb: GenerationCompleted → UI updates instantly
(Polling fallback if WebSocket drops)
```

---

## 4. Feature Scope

### 4.1 Authentication

| Feature | Included |
|---|---|
| Email + password registration | ✅ |
| Email verification (queued) | ✅ |
| Login / logout | ✅ |
| Password reset | ✅ |
| Sanctum token issuance | ✅ |
| Token refresh + revocation | ✅ |
| Social / OAuth login | ❌ |
| Two-factor authentication | ❌ |

### 4.2 Subscriptions & Entitlements

| Feature | Included | Notes |
|---|---|---|
| Plans defined in config | ✅ | `config/plans.php` |
| RevenueCat webhook ingestion | ✅ | Syncs to `subscriptions` table |
| Entitlement middleware | ✅ | `HasActiveSubscription` |
| Subscription status on User | ✅ | `is_subscribed`, `plan`, `trial_ends_at`, `expires_at` |
| Web billing portal | ✅ | Stripe Customer Portal via RevenueCat |
| Trial support | ✅ | Configurable per plan |
| Grace period | ✅ | Configurable |
| One-time purchase support | ✅ | RevenueCat non-subscription products |
| Credits / usage-based billing | ❌ | Per product if needed |

Monetisation model (freemium, subscription, one-time, credits) is intentionally left per product.

### 4.3 File Storage

| Feature | Included |
|---|---|
| DigitalOcean Spaces config (S3 driver) | ✅ |
| Signed URL generation | ✅ |
| File upload API endpoint | ✅ |
| File deletion on user deletion (Observer) | ✅ |
| CDN endpoint configuration | ✅ |

### 4.4 Async AI Job Pattern

| Feature | Included | Notes |
|---|---|---|
| `generations` table | ✅ | id, user_id, status, result_url, error |
| `GenerationJob` base class | ✅ | Extend per product |
| Third-party API call + retry logic | ✅ | |
| Result stored to DO Spaces | ✅ | |
| `GenerationStarted` event | ✅ | Broadcasts via Reverb |
| `GenerationCompleted` event | ✅ | Broadcasts via Reverb |
| `GenerationFailed` event | ✅ | Broadcasts via Reverb + user notification |
| Generation status endpoint | ✅ | `GET /api/v1/generations/{id}` |

### 4.5 WebSockets (Reverb)

| Feature | Included | Notes |
|---|---|---|
| Reverb server configured | ✅ | Forge daemon |
| Private channel: `user.{id}` | ✅ | Personal notifications |
| Presence channel scaffold | ✅ | Multi-user products (e.g. Roundtable) |
| Laravel Echo + Pusher JS client | ✅ | |
| `useChannel` Vue composable | ✅ | Subscribe, listen, cleanup |
| `usePresenceChannel` Vue composable | ✅ | Join/leave/member tracking |
| `useGeneration` Vue composable | ✅ | Real-time status, replaces polling |
| Polling fallback | ✅ | Single poll if WS connection drops |

### 4.6 Superadmin Panel (Filament)

| Feature | Included |
|---|---|
| User list, search, filter | ✅ |
| Subscription override | ✅ |
| User impersonation | ✅ |
| Ban / suspend user | ✅ |
| Generation history | ✅ |
| Queue + failed job dashboard | ✅ |
| Role management | ❌ |

### 4.7 Vue SPA Shell

| Feature | Included |
|---|---|
| Auth pages (login, register, reset, verify) | ✅ |
| Dashboard shell (empty, per product) | ✅ |
| Subscription / upgrade page | ✅ |
| Account settings (name, email, password, delete) | ✅ |
| Sidebar + mobile nav shell | ✅ |
| Axios client + interceptors | ✅ |
| Route guards (auth + subscription) | ✅ |
| shadcn-style base components | ✅ |
| Capacitor-aware build config | ✅ |
| FCM push notification bridge | ✅ |

---

## 5. Developer Experience

### 5.1 Repository structure
```
saas-starter/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/V1/        # All API controllers
│   │   │   ├── Auth/                  # Starter — do not edit
│   │   │   ├── Subscription/          # Starter — do not edit
│   │   │   └── {ProductName}/         # Add product controllers here
│   │   └── Controllers/Admin/         # Filament only
│   ├── Jobs/
│   │   └── GenerationJob.php          # Base class — extend per product
│   ├── Models/
│   │   ├── User.php                   # Subscription + storage fields
│   │   └── Generation.php             # Job tracking
│   ├── Events/
│   │   ├── GenerationStarted.php
│   │   ├── GenerationCompleted.php
│   │   └── GenerationFailed.php
│   ├── Services/
│   │   ├── RevenueCatService.php
│   │   └── StorageService.php
│   └── Middleware/
│       └── HasActiveSubscription.php
├── config/
│   └── plans.php
├── database/migrations/
├── routes/
│   ├── api.php                        # /api/v1
│   └── web.php                        # Filament + SPA catch-all
├── frontend/
│   ├── src/
│   │   ├── pages/
│   │   ├── components/ui/             # shadcn-style base components
│   │   ├── composables/
│   │   │   ├── useAuth.ts
│   │   │   ├── useSubscription.ts
│   │   │   ├── useGeneration.ts
│   │   │   ├── useChannel.ts
│   │   │   └── usePresenceChannel.ts
│   │   ├── router/
│   │   └── api/
│   ├── capacitor.config.ts
│   └── vite.config.ts
├── docs/
│   ├── PRD.md
│   ├── BUILD_PHASES.md
│   ├── TESTING.md
│   └── STARTER_IMPROVEMENTS.md       # Log learnings per product
├── .env.example
└── README.md
```

### 5.2 Setup flow
```bash
gh repo create my-product --template org/saas-starter
composer install && npm install
cp .env.example .env
# Configure: DB, RevenueCat, Stripe, DO Spaces, mail, Redis
php artisan saas:install
php artisan serve & npm run dev
```

### 5.3 `saas:install` command

- Generates app key
- Runs migrations
- Seeds plans from `config/plans.php`
- Prompts to create superadmin
- Publishes Filament assets
- Configures storage symlink
- Optionally seeds demo user

### 5.4 Environment variables
```env
APP_NAME=
APP_URL=
DB_CONNECTION=mysql
REVENUECAT_API_KEY=
REVENUECAT_WEBHOOK_SECRET=
STRIPE_KEY=
STRIPE_SECRET=
DO_SPACES_KEY=
DO_SPACES_SECRET=
DO_SPACES_REGION=
DO_SPACES_BUCKET=
DO_SPACES_CDN_ENDPOINT=
REVERB_APP_ID=
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=
REVERB_PORT=8080
MAIL_MAILER=smtp
QUEUE_CONNECTION=redis
REDIS_URL=
```

### 5.5 Build targets
```bash
npm run dev              # Web local dev
npm run build            # Web production
npm run build:mobile     # Vue build + Capacitor sync
npx cap open ios
npx cap open android
```

---

## 6. Per-Product Customisation Points

| What | Where |
|---|---|
| Plans and pricing | `config/plans.php` + RevenueCat dashboard |
| Product API endpoints | `app/Http/Controllers/Api/V1/{ProductName}/` |
| AI generation logic | Extend `GenerationJob` |
| Product UI pages | `frontend/src/pages/` |
| Product components | `frontend/src/components/` |
| Navigation items | `frontend/src/components/AppNav.vue` |

---

## 7. Open Questions

| Question | Status |
|---|---|
| Starter repo name | Open |
| Include landing page shell? | Open |
| Pinia vs composables-only for state? | Recommend Pinia — confirm |
| FCM directly vs OneSignal for push? | Open |
| PHP pinned to 8.3+? | Assumed yes — confirm |
| Horizon included or optional? | Included — Redis already required for Reverb |

---

## 8. Non-Goals

- Not multi-tenant
- Filament is internal ops only — never customer-facing
- No business logic or domain model
- No CI/CD config
- No landing pages
- Monetisation model not prescribed