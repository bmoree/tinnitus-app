# SaaS Starter (B2C)

## What This Is

A production-ready GitHub template repository for bootstrapping independent B2C SaaS products — web and mobile — without prescribing business logic. Built on Laravel 11 + Vue 3 SPA + Capacitor, it provides auth, subscriptions (RevenueCat), file storage (DigitalOcean Spaces), async AI job pipeline, real-time WebSockets (Reverb), FCM push notifications, a Filament superadmin panel, and a paid-mode feature toggle out of the box. Each product clones the template and builds on top independently.

## Core Value

A developer can clone, run `saas:install`, and have a fully working foundation (auth, subscriptions, storage, real-time) running locally in under 30 minutes.

## Current State

**Shipped:** v1.0 MVP (2026-04-05)
**Codebase:** ~10,900 LOC PHP, ~7,400 LOC TypeScript/Vue
**Test coverage:** 70+ PHPUnit tests, Vitest component tests, Playwright E2E

## Requirements

### Validated

- ✓ User auth: register, verify, login, logout, password reset — v1.0
- ✓ Account settings: name, email, password update, account deletion — v1.0
- ✓ RevenueCat subscriptions: webhook ingestion, entitlements, Web Billing, portal — v1.0
- ✓ Superadmin panel: user management, subscription override, impersonation, ban — v1.0
- ✓ File storage: DO Spaces upload, signed URLs, CDN, account deletion cleanup — v1.0
- ✓ Async AI jobs: generation pipeline, retry, broadcast events, status API — v1.0
- ✓ WebSockets: Reverb, private/presence channels, Vue composables, toast — v1.0
- ✓ Vue SPA: auth pages, dashboard, upgrade page, settings, nav, route guards — v1.0
- ✓ Mobile: Capacitor, FCM push, deep links, safe areas, network fallback — v1.0
- ✓ Test infra: PHPUnit, factories, fakes, Vitest, Playwright — v1.0
- ✓ DX: saas:install, .env.example, README, Makefile, setup.sh — v1.0
- ✓ Security: rate limiting, CSRF, security headers, token expiry, timing-safe auth — v1.0
- ✓ Paid-mode toggle: PAID_MODE_ENABLED flag, middleware bypass, artisan commands — v1.0

### Active

- [ ] Full iOS Simulator + Android Emulator verification (MOB-12)

### Out of Scope

- **Business logic** — Infrastructure only; product logic is per-clone concern
- **Multi-tenancy** — Each product is a standalone clone
- **Social / OAuth login** — Per-product concern
- **Two-factor authentication** — Per-product concern
- **i18n / localisation** — Per-product concern
- **Credits / usage-based billing** — Per-product concern
- **CI/CD pipelines (wired)** — Per-product; GitHub Actions stub included
- **Landing pages** — Per-product
- **Role management** — Superadmin only; roles are a product concern
- **Laravel Cashier** — RevenueCat abstracts all payment surfaces
- **Inertia.js** — Incompatible with Capacitor mobile

## Context

Shipped v1.0 with 20 phases across 4 days. Template is ready for product builds.

**Target products:**
- **Roundtable** — multi-persona AI deliberation (web-first)
- **Audiobook Generator** — AI-generated audiobooks for parents (web + mobile)
- **Tinnitus Audio Generator** — personalised relief audio (web + mobile)

**Architecture:** Monorepo — `backend/` (Laravel API at api.saas.test), `clients/vue/` (SPA at vue.saas.test), `clients/react/` (placeholder). Caddy HTTPS proxy with mkcert.

## Constraints

- **Tech stack**: Laravel 11 + PHP 8.3+, Vue 3 (Composition API), Capacitor — no Inertia.js, no Laravel Cashier
- **Deployment**: Laravel Forge — Reverb as daemon, Redis for Horizon and Reverb
- **Storage**: DigitalOcean Spaces (S3-compatible)
- **Subscriptions**: RevenueCat only — App Store, Play Store, Stripe
- **Admin panel**: Filament isolated to `/admin`

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| No Inertia.js | Pure API + Vue SPA = one codebase for web and mobile (Capacitor) | ✓ Good — Capacitor works seamlessly |
| No Laravel Cashier | RevenueCat abstracts all payment surfaces | ✓ Good — Web Billing + mobile in one SDK |
| RevenueCat for subscriptions | Single entitlements API across all stores | ✓ Good — presentPaywall + managementUrl confirmed |
| Laravel Reverb for WebSockets | First-party, runs on Forge, Redis pub/sub | ✓ Good — private/presence channels work |
| Horizon included | Redis already required; async jobs + monitoring free | ✓ Good |
| Filament superadmin only | Avoids Livewire/Vue paradigm conflict | ✓ Good — clean isolation at /admin |
| DigitalOcean Spaces | S3-compatible, cheap, signed URLs built in | ✓ Good |
| Monorepo with Caddy | HTTPS .test domains, clean separation | ✓ Good — HMR works through Caddy |
| shadcn-vue manual install | CLI framework detection failed; manual works reliably | ⚠️ Revisit — CLI may improve |
| PAID_MODE_ENABLED toggle | Products can launch free, flip to paid later | ✓ Good — clean middleware bypass |

---
*Last updated: 2026-04-05 after v1.0 milestone*
