# Phase 18: Mobile App Store Readiness - Context

**Gathered:** 2026-04-04
**Status:** Ready for planning

<domain>
## Phase Boundary

Implement the critical mobile app features needed for App Store / Play Store submission and a polished first-run experience: ToS/privacy acceptance, restore purchases, keyboard handling, onboarding flow, bottom tab navigation, splash-to-auth routing, skeleton loading screens, offline banner, and in-app support contact. Also introduces a centralized app config endpoint and Filament admin management for app settings.

**Descoped from original roadmap:** Sentry error tracking — moved to a future phase.

</domain>

<decisions>
## Implementation Decisions

### Bottom Tab Navigation
- **D-01:** Bottom tabs on mobile (`<md` breakpoint), sidebar on desktop (`>=md`). Clean separation — one nav pattern per form factor.
- **D-02:** MobileNav drawer component removed on mobile — bottom tabs replace it entirely.
- **D-03:** Tab items mirror `nav.config.ts`: Dashboard, Upgrade, Settings. Same 3 items, driven from the same config. Upgrade tab hides when paid mode is off (Phase 19 integration ready).
- **D-04:** Topbar remains on mobile but hamburger menu trigger is removed (no drawer to open). Topbar provides branding and sign-out.
- **D-05:** Bottom tabs render only on authenticated screens (inside AppLayout). Auth screens use AuthLayout with no tabs.

### Onboarding Flow
- **D-06:** Onboarding triggers on first app launch, BEFORE auth — user sees value pitch then lands on register/login.
- **D-07:** Completion flag stored in `localStorage` only (`hasCompletedOnboarding`). Resets on reinstall (acceptable — re-onboarding on new device is fine). No migration needed.
- **D-08:** 3 swipeable placeholder slides with named slot pattern. Each slide is a slot so cloned products replace content without touching the component.
- **D-09:** Skip affordance visible on every slide. Skip and completion both set the localStorage flag.
- **D-10:** After onboarding completes (or skip), user lands on the **register page** with a prominent "I already have an account" link to login. Biases toward signup conversion.
- **D-11:** Router guard checks `hasCompletedOnboarding` in localStorage. If not set and route is `/login` or `/register`, redirect to `/onboarding` first.

### ToS & Legal Acceptance
- **D-12:** Checkbox on registration form: "I agree to the Terms of Service and Privacy Policy" with inline links. Required field — form won't submit without it.
- **D-13:** ToS/Privacy URLs and ToS version come from `GET /api/v1/config` endpoint. Registration form renders checkbox dynamically from config response.
- **D-14:** `accepted_tos_at` and `accepted_tos_version` columns on users table. Stored on registration.
- **D-15:** Legal documents are external URLs opened in Capacitor in-app browser (WebView). Not hosted in the Vue app.

### ToS Version Re-acceptance
- **D-16:** Claude's discretion on whether to include version-tracked re-acceptance. Recommended: include it since the config endpoint already returns `tos_version` and the user model stores `accepted_tos_version` — the check is trivial.

### App Config Endpoint & Admin
- **D-17:** `GET /api/v1/config` is a public endpoint (no auth required). Returns: `paid_mode`, `support_email`, `tos_url`, `privacy_url`, `tos_version`, and any other app-level config.
- **D-18:** Config values stored in database (new `app_settings` table or similar), managed via Filament superadmin panel.
- **D-19:** Filament resource for managing app settings: support email, ToS URL, Privacy Policy URL, ToS version. Superadmins can update these without redeploying.

### Support & Help Contact
- **D-20:** Settings page gets a new "Help & Support" section with a mailto link.
- **D-21:** Support email address comes from the `/api/v1/config` endpoint (managed in superadmin).
- **D-22:** Mailto link auto-includes diagnostic info in pre-filled body: app version, platform (iOS/Android/web), user ID.

### Restore Purchases
- **D-23:** "Restore Purchases" button on UpgradePage calling RevenueCat `restorePurchases()`. Success/failure feedback via toast.

### Keyboard Handling
- **D-24:** Install `@capacitor/keyboard` plugin. Keyboard-aware scroll on all form pages (login, register, settings, forgot-password, reset-password).

### Splash-to-Auth Routing
- **D-25:** Claude's discretion on implementation. Core requirement: splash screen holds until auth hydration completes, then routes to correct screen (onboarding if first launch, dashboard if authenticated, login/register if guest).

### Skeleton Loading Screens
- **D-26:** Claude's discretion on skeleton component design. Must exist and be applied to dashboard, settings, and upgrade pages during data fetching.

### Offline Banner
- **D-27:** Claude's discretion on implementation. Network listener already exists in `capacitor.ts`. Must show a visible banner when offline and auto-dismiss on reconnect.

### Claude's Discretion
- ToS version re-acceptance flow details (D-16)
- Splash-to-auth routing implementation (D-25)
- Skeleton component design and animation style (D-26)
- Offline banner position, style, and animation (D-27)
- App settings storage approach (single-row table vs key-value, etc.)
- Naming of artisan commands if any are needed for config management

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Feature Gap Analysis (Source Document)
- `docs/MOBILE-APP-FEATURE-GAP-ANALYSIS.md` — P0 and P1 priorities that define this phase's scope

### Navigation & Layout
- `clients/vue/src/nav.config.ts` — Nav item config; bottom tabs should read from same source (D-03)
- `clients/vue/src/layouts/AppLayout.vue` — Current layout with sidebar + topbar + mobile drawer; bottom tabs integrate here (D-01, D-02)
- `clients/vue/src/components/AppTopbar.vue` — Topbar component; hamburger trigger removed on mobile (D-04)
- `clients/vue/src/components/MobileNav.vue` — Mobile drawer; replaced by bottom tabs on mobile (D-02)
- `clients/vue/src/components/AppSidebar.vue` — Desktop sidebar; kept as-is (D-01)

### Router & Auth
- `clients/vue/src/router/index.ts` — Route definitions and guards; onboarding guard added here (D-11)
- `clients/vue/src/stores/auth.ts` — Auth store with hydrate(); splash routing depends on this (D-25)
- `clients/vue/src/stores/subscription.ts` — Subscription store; config endpoint may affect hydration

### Registration & ToS
- `clients/vue/src/pages/auth/RegisterPage.vue` — Registration form; ToS checkbox added here (D-12)
- `backend/app/Http/Controllers/Api/V1/Auth/RegisterController.php` — Registration endpoint; stores accepted_tos_at (D-14)

### Capacitor & Native
- `clients/vue/src/lib/capacitor.ts` — Capacitor init; network listener for offline banner (D-27), keyboard handling (D-24)
- `clients/vue/capacitor.config.ts` — Splash screen config; launchAutoHide needs adjustment (D-25)

### Subscription / Paywall
- `clients/vue/src/pages/UpgradePage.vue` — Upgrade page; restore purchases button added here (D-23)
- `clients/vue/src/plugins/revenuecat.ts` — RevenueCat SDK init

### Settings
- `clients/vue/src/pages/SettingsPage.vue` — Settings page; help section added here (D-20)
- `clients/vue/src/components/settings/BillingSection.vue` — Billing section for reference

### Superadmin
- `backend/app/Filament/` — Filament admin resources; new AppSettings resource (D-19)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `nav.config.ts` NavItem interface: Already has `requiresSubscription` field — bottom tabs can read from same config
- `useFormErrors` composable: Established form validation pattern for ToS checkbox validation
- `useToast` composable: For restore purchases success/failure feedback
- `capacitor.ts` `onNetworkChange()`: Network listener ready for offline banner
- `capacitor.ts` `isNative()` / `isPlatform()`: Platform detection for conditional rendering
- shadcn-vue Sheet component: Used for current mobile drawer — can study its animation patterns
- `safeRedirect()`: URL validation utility for post-onboarding routing

### Established Patterns
- Router meta fields (`requiresAuth`, `requiresGuest`) — onboarding guard follows same pattern
- Pinia stores for shared state — config endpoint response cached in a store
- `localStorage` for client preferences (`nav_collapsed`, `auth_token`) — onboarding flag follows same pattern
- Axios interceptor for API calls — config endpoint fetched through same client
- Filament resources for admin CRUD — AppSettings follows same pattern

### Integration Points
- `AppLayout.vue` — bottom tabs component added, MobileNav conditionally hidden on mobile
- `AppTopbar.vue` — hamburger button hidden on mobile when tabs active
- `router/index.ts` — onboarding guard in beforeEach, onboarding route added
- `RegisterPage.vue` — ToS checkbox + accepted_tos_version in form submission
- `UpgradePage.vue` — restore purchases button
- `SettingsPage.vue` — new HelpSection component
- `capacitor.config.ts` — SplashScreen.launchAutoHide set to false for controlled dismissal
- `backend/routes/api.php` — new GET /api/v1/config public endpoint
- `backend/database/migrations/` — users table (tos columns), app_settings table
- `backend/app/Filament/` — AppSettings resource

</code_context>

<specifics>
## Specific Ideas

- Onboarding → Register page with prominent "I already have an account" login link (user specified this exact flow)
- Support email, ToS URLs, and other app config should all be managed from the Filament superadmin panel — not hardcoded or .env-only
- The `/api/v1/config` endpoint becomes the central place for all app-level config that the client needs (paid mode from Phase 19 will also live here)
- Mailto link should pre-fill body with diagnostic info (app version, platform, user ID) for easier support triage

</specifics>

<deferred>
## Deferred Ideas

- **Sentry error tracking** — originally in Phase 18 scope (success criteria #4), user explicitly descoped. Should be its own phase or added to a future observability phase.
- **Analytics foundation** — identified in gap analysis as P1 but not in Phase 18 scope
- **Biometric authentication** — P2 in gap analysis, future phase
- **In-app rating prompt** — P2 in gap analysis, future phase
- P2/P3 features from gap analysis: force update, pull-to-refresh, deep linking, GDPR export, haptics, MFA, session management, local notifications, dark mode toggle

</deferred>

---

*Phase: 18-mobile-app-store-readiness*
*Context gathered: 2026-04-04*
