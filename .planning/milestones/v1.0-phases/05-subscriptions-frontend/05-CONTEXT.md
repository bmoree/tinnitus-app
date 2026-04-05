# Phase 5: Subscriptions Frontend - Context

**Gathered:** 2026-04-02
**Status:** Ready for planning

<domain>
## Phase Boundary

An unsubscribed user is redirected to an upgrade page that renders RevenueCat's paywall UI, can complete Stripe checkout through RevenueCat's Web SDK, and a subscribed user can access the RevenueCat billing portal from account settings. Subscription route guard gates premium routes. A separate Pinia store manages subscription state via RevenueCat's `getCustomerInfo()`.

One-time purchase products are supported via RevenueCat offerings (displayed on the paywall alongside subscriptions). Custom pricing UI, in-app cancellation flows, and Stripe portal configuration are out of scope.

</domain>

<decisions>
## Implementation Decisions

### Paywall & Pricing UI

- **D-01:** Use **RevenueCat `presentPaywall()`** to render the upgrade page. The Vue page component mounts a container `<div>` and calls `presentPaywall({ htmlTarget })`. All plan display, pricing, and checkout UI is managed by RevenueCat — designed in the RevenueCat dashboard. Zero custom pricing cards to build. Consistent across web and mobile (Capacitor).
- **D-02:** One-time purchase products appear alongside subscriptions on the paywall — configured in RevenueCat dashboard via Offerings, not custom Vue code.

### Checkout Flow

- **D-03:** Checkout is handled entirely by RevenueCat's `presentPaywall()` → Stripe integration. No custom Stripe Checkout implementation needed.
- **D-04:** After successful purchase (`presentPaywall()` resolves with `purchaseResult`), **redirect to dashboard**. Refresh subscription state in `useSubscriptionStore` via `getCustomerInfo()` before navigating.

### Subscription Route Guard

- **D-05:** **Hard redirect to `/upgrade`** when an unsubscribed user hits a subscription-guarded route. The original route is preserved in `?redirect=` query param. After checkout + redirect to dashboard, the `?redirect=` param could be used to land on the intended page. Mirrors the existing auth guard pattern in `router/index.ts`.
- **D-06:** Guard reads subscription state from `useSubscriptionStore.isSubscribed`. Routes opt in via `meta: { requiresSubscription: true }` — the `nav.config.ts` `requiresSubscription` flag already exists for nav item visibility.

### Subscription State Management

- **D-07:** **Separate `useSubscriptionStore`** Pinia store (not merged into `useAuthStore`). Aligns with Phase 2 D-04 which deferred subscription state to a separate store. Store calls `getCustomerInfo()` on app boot and exposes `isSubscribed`, `plan`, `entitlements`, `managementUrl`.
- **D-08:** Store is hydrated after auth store hydration — subscription check requires an authenticated user. Boot sequence: `useAuthStore.hydrate()` → `useAuthStore.fetchUser()` → `useSubscriptionStore.fetchSubscription()`.

### RevenueCat SDK Initialization

- **D-09:** **Vue plugin in `main.ts`** calls `Purchases.configure({ apiKey, appUserId })` on app boot. The `appUserId` comes from the authenticated user (from `useAuthStore`). The shared instance is available everywhere via `Purchases.getSharedInstance()`.
- **D-10:** API key stored in env var (`VITE_REVENUECAT_WEB_API_KEY`). The plugin reads from `import.meta.env`.

### Billing Portal (Account Settings)

- **D-11:** The Phase 3 billing placeholder Card in account settings is **activated** in this phase. It displays: current plan name, subscription status, next renewal date — all from `useSubscriptionStore` state (sourced from `getCustomerInfo()`).
- **D-12:** A **"Manage Billing" button** opens `managementUrl` (from `getCustomerInfo()`) in a new tab. This is RevenueCat's customer portal — handles cancellation, payment method updates, plan changes. No custom management UI needed.
- **D-13:** For unsubscribed users, the billing Card shows a prompt to subscribe with a link to `/upgrade`.

### Claude's Discretion

- RevenueCat plugin implementation details (Vue plugin pattern)
- `useSubscriptionStore` internal structure and action naming
- How `presentPaywall()` container element is sized/styled within the page layout
- Error handling when `presentPaywall()` or `getCustomerInfo()` fails
- Whether `fetchSubscription()` runs in router guard or in `App.vue` mounted
- Loading skeleton while subscription state is being fetched

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Requirements
- `.planning/REQUIREMENTS.md` — SUB-12 (Stripe web checkout), SUB-13 (billing portal), SUB-14 (one-time purchases), SPA-07 (upgrade/pricing page), SPA-12 (subscription route guard)

### RevenueCat Web SDK Documentation
- https://www.revenuecat.com/docs/web/web-billing/web-sdk — SDK installation, configure(), getOfferings(), purchase(), getCustomerInfo(), presentPaywall()
- https://www.revenuecat.com/docs/web/web-billing/paywalls — Web Paywalls rendering and customization
- https://www.revenuecat.com/docs/web/web-billing/customer-portal — Customer portal (managementUrl from getCustomerInfo())

### Prior Phase Context
- `.planning/phases/02-vue-spa-shell/02-CONTEXT.md` — D-01 (shadcn-vue), D-03/D-04 (Pinia useAuthStore, subscription state deferred to separate store), D-06 (nav.config.ts with requiresSubscription flag), D-08/D-09 (form UX patterns)
- `.planning/phases/03-account-settings/03-CONTEXT.md` — D-08 (billing portal placeholder Card in settings page — this phase activates it)

### Project Context
- `.planning/PROJECT.md` — Constraints (RevenueCat only, no Laravel Cashier), Key Decisions table

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- shadcn-vue Card, Button, Badge, Toast components in `src/components/ui/` — used for billing Card in settings
- `useAuthStore` (Pinia) in `src/stores/auth.ts` — provides `user`, `token`, `isAuthenticated` for SDK init and guard coordination
- Auth route guard in `src/router/index.ts` — subscription guard follows the same `beforeEach` pattern
- `nav.config.ts` — `NavItem.requiresSubscription` flag already defined, needs to be read by the sidebar

### Established Patterns
- Router guards check store state and redirect with `?redirect=` query param (auth guard pattern)
- Pinia stores hydrate from localStorage on boot, then verify via API
- Server errors inline under fields, button spinner + disabled on submit (Phase 2 D-08/D-09)

### Integration Points
- Phase 4 (Subscriptions Backend) provides RevenueCat webhook ingestion and server-side subscription state — Phase 5 reads client-side state via RC Web SDK `getCustomerInfo()`
- Phase 3 billing placeholder Card in account settings — Phase 5 replaces disabled state with live subscription data
- `main.ts` — RC plugin registration point
- `src/router/index.ts` — subscription guard added to `beforeEach`

</code_context>

<specifics>
## Specific Ideas

- RevenueCat `presentPaywall()` takes an `htmlTarget` element — the upgrade page Vue component uses a `ref` on a `<div>` and passes it in `onMounted()`. The paywall renders inside the div.
- `managementUrl` from `getCustomerInfo()` is the key to billing portal — no Stripe Customer Portal session creation needed on the backend.
- Boot sequence must be ordered: auth hydrate → fetch user → configure RC SDK (needs appUserId) → fetch subscription. Guard must wait for this chain before evaluating.
- `@revenuecat/purchases-js` is the npm package. Install via `npm install --save @revenuecat/purchases-js`.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>

---

*Phase: 05-subscriptions-frontend*
*Context gathered: 2026-04-02*
