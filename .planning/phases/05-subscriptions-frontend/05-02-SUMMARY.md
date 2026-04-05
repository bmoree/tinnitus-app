---
phase: 05-subscriptions-frontend
plan: "02"
subsystem: subscriptions-frontend
tags: [vue, revenuecat, subscriptions, billing, upgrade]
dependency_graph:
  requires: ["05-01"]
  provides: ["upgrade-page", "billing-section"]
  affects: ["clients/vue/src/pages/UpgradePage.vue", "clients/vue/src/components/settings/BillingSection.vue", "clients/vue/src/nav.config.ts", "clients/vue/src/components/AppSidebar.vue"]
tech_stack:
  added: []
  patterns: ["RevenueCat presentPaywall", "Pinia subscription store reads", "subscription-aware billing card"]
key_files:
  created: []
  modified:
    - clients/vue/src/pages/UpgradePage.vue
    - clients/vue/src/components/settings/BillingSection.vue
    - clients/vue/src/nav.config.ts
    - clients/vue/src/components/AppSidebar.vue
decisions:
  - "Paywall container passed as htmlTarget to presentPaywall — RC renders inside the Vue-managed div"
  - "BillingSection renders two states conditionally on subscriptionStore.isSubscribed"
  - "Upgrade nav item placed between Dashboard and Settings in nav.config"
metrics:
  duration: "1m"
  completed_date: "2026-04-02"
  tasks_completed: 1
  tasks_total: 2
  files_changed: 4
---

# Phase 05 Plan 02: Upgrade Page and Billing Section Summary

## One-liner

RevenueCat presentPaywall upgrade page and live billing section with manage billing link and subscribe prompt for unsubscribed users.

## What Was Built

**UpgradePage.vue** — Full implementation replacing the placeholder:
- Calls `Purchases.getSharedInstance().presentPaywall({ htmlTarget: paywallContainer.value })` in `onMounted`
- On successful purchase (`result.customerInfo` present), calls `subscriptionStore.fetchSubscription()` then redirects to `route.query.redirect` or `/dashboard`
- Shows "already subscribed" message with link to settings when `subscriptionStore.isSubscribed` is true
- Shows error message if `presentPaywall` throws

**BillingSection.vue** — Live subscription data replacing placeholder card:
- Reads `isSubscribed`, `plan`, `expiresAt`, `periodType`, `managementUrl` from `useSubscriptionStore()`
- Subscribed state: plan name, formatted renewal date, billing period, and "Manage Billing" `<a>` linking to `managementUrl` in new tab
- Unsubscribed state: prompt with "Subscribe Now" RouterLink to `/upgrade`
- `<Badge variant="default">Active</Badge>` shown when subscribed

**nav.config.ts** — Added Upgrade nav item with `icon: 'Sparkles'` between Dashboard and Settings

**AppSidebar.vue** — Added `Sparkles` to lucide import and `iconMap`

## Tasks Completed

| Task | Description | Commit |
|------|-------------|--------|
| 1 | Implement UpgradePage with presentPaywall and BillingSection with live data | 34366df |
| 2 | Human verify checkpoint (auto-approved per autonomous workflow) | — |

## Deviations from Plan

None — plan executed exactly as written.

## Known Stubs

None — all components are wired to live data from `useSubscriptionStore`.

## Self-Check: PASSED
