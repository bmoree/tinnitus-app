# Phase 5: Subscriptions Frontend - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-02
**Phase:** 05-subscriptions-frontend
**Areas discussed:** Pricing page layout, Checkout flow, Subscription route guard, Billing portal wiring

---

## Pricing Page Layout

| Option | Description | Selected |
|--------|-------------|----------|
| RevenueCat presentPaywall | Call presentPaywall() with HTML target. RC renders full paywall. Zero custom UI. | ✓ |
| Custom UI + RC purchase() | Use getOfferings() to fetch plans, build custom cards with shadcn, call purchase() for checkout. | |
| You decide | Claude picks based on project constraints. | |

**User's choice:** RevenueCat presentPaywall
**Notes:** User initially flagged that RevenueCat provides full paywall functionality and SDK — prompted a research pivot from custom pricing cards to RC's built-in paywall rendering. This was the key insight that reshaped the entire phase approach.

---

## Post-Checkout Experience

| Option | Description | Selected |
|--------|-------------|----------|
| Redirect to dashboard | After presentPaywall() resolves, redirect to dashboard. Refresh subscription state. | ✓ |
| Success toast + stay on page | Show toast, update page to reflect subscription. User navigates away manually. | |
| Success interstitial page | Redirect to /welcome or /subscription-confirmed page with onboarding. | |

**User's choice:** Redirect to dashboard
**Notes:** Simple and immediate. Refresh subscription state in Pinia store before navigating.

---

## Subscription Route Guard

| Option | Description | Selected |
|--------|-------------|----------|
| Hard redirect to /upgrade | Same pattern as auth guard — redirect with ?redirect= query param. | ✓ |
| Soft modal overlay | Show modal with upgrade prompt, stay on page. | |
| Inline upsell banner | Render blurred/truncated page content with upsell banner. | |

**User's choice:** Hard redirect to /upgrade
**Notes:** Consistent with existing auth guard pattern in router/index.ts.

---

## Subscription State Management

| Option | Description | Selected |
|--------|-------------|----------|
| Extend useAuthStore | Add isSubscribed, plan, entitlements to existing auth store. | |
| Separate useSubscriptionStore | New Pinia store for subscription state. Cleaner separation. | ✓ |
| You decide | Claude picks based on codebase patterns. | |

**User's choice:** Separate useSubscriptionStore
**Notes:** Aligns with Phase 2 D-04 which deferred subscription state to a separate store.

---

## Billing Portal Wiring

| Option | Description | Selected |
|--------|-------------|----------|
| Subscription info + cancel button | Show plan info, cancel via RC REST API. Email links for payment method updates. | |
| Stripe Customer Portal redirect | Redirect to Stripe's hosted portal. Full self-service. | |
| Both: info + Stripe portal link | Show RC info + Stripe portal link for payment method changes. | |

**User's choice:** Use managementUrl from getCustomerInfo()
**Notes:** User corrected the approach — RevenueCat's Web SDK returns managementUrl in getCustomerInfo() that links directly to their customer portal. No need for Stripe portal setup or custom cancel flow. The billing Card shows subscription info + "Manage Billing" button opening managementUrl.

---

## SDK Initialization

| Option | Description | Selected |
|--------|-------------|----------|
| Plugin in main.ts | Vue plugin that calls Purchases.configure() on boot. Shared instance available globally. | ✓ |
| Inside useSubscriptionStore | Lazy init inside store's first action call. | |
| You decide | Claude picks based on codebase patterns. | |

**User's choice:** Plugin in main.ts
**Notes:** Clean, runs once on boot. API key from VITE_REVENUECAT_WEB_API_KEY env var.

---

## Claude's Discretion

- RevenueCat plugin implementation details
- useSubscriptionStore internal structure
- presentPaywall() container sizing/styling
- Error handling for RC SDK calls
- fetchSubscription() timing (guard vs App.vue)
- Loading skeleton while subscription state loads

## Deferred Ideas

None — discussion stayed within phase scope.
