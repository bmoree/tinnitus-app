---
phase: 05-subscriptions-frontend
plan: 01
subsystem: payments
tags: [revenuecat, pinia, vue-router, typescript, subscription]

requires:
  - phase: 04-subscriptions-backend
    provides: RevenueCat webhook ingestion and subscription state synced to DB

provides:
  - RevenueCat Web SDK installed and configured in Vue SPA
  - Pinia subscription store with fetchSubscription() and reset()
  - SubscriptionState type definitions
  - revenueCatPlugin with configureRevenueCat / isRevenueCatConfigured / resetRevenueCat
  - Router subscription guard redirecting unsubscribed users to /upgrade?redirect=<original>
  - /upgrade route placeholder for Plan 02
  - Logout clears subscription state and resets RC configuration

affects: [05-02-subscriptions-frontend, any route using requiresSubscription meta]

tech-stack:
  added: ["@revenuecat/purchases-js"]
  patterns:
    - "RC SDK configured lazily in router guard after auth hydration — appUserId known at that point"
    - "Subscription guard placed after auth guard in beforeEach — auth check must precede subscription check"
    - "resetRevenueCat() + subscriptionStore.reset() called together on logout for clean state"

key-files:
  created:
    - clients/vue/src/types/subscription.ts
    - clients/vue/src/stores/subscription.ts
    - clients/vue/src/plugins/revenuecat.ts
    - clients/vue/src/pages/UpgradePage.vue
  modified:
    - clients/vue/package.json
    - clients/vue/src/router/index.ts
    - clients/vue/src/stores/auth.ts

key-decisions:
  - "RC SDK configured lazily in router guard (not plugin install) — user ID unavailable at app boot"
  - "Separate resetRevenueCat() + subscriptionStore.reset() called on logout for idempotent cleanup"
  - "UpgradePage.vue is a stub — full presentPaywall() implementation deferred to Plan 02"

patterns-established:
  - "Plugin pattern: plain exported functions (configureRevenueCat, isRevenueCatConfigured, resetRevenueCat) instead of Vue plugin object"

requirements-completed: [SPA-12]

duration: 8min
completed: 2026-04-02
---

# Phase 05 Plan 01: RevenueCat Web SDK Integration Summary

**RevenueCat Web SDK installed with Pinia subscription store, lazy RC configuration on authenticated navigation, and subscription route guard redirecting unsubscribed users to /upgrade**

## Performance

- **Duration:** 8 min
- **Started:** 2026-04-02T14:00:00Z
- **Completed:** 2026-04-02T14:07:38Z
- **Tasks:** 2
- **Files modified:** 7

## Accomplishments

- Installed `@revenuecat/purchases-js` and wired subscription types and Pinia store
- Created RC plugin with lazy configuration (configureRevenueCat called once after auth hydration in router guard)
- Added subscription route guard — unsubscribed users navigating to `requiresSubscription` routes are redirected to `/upgrade?redirect=<original>`
- Logout now resets subscription store and RC configuration state

## Task Commits

1. **Task 1: Install RC SDK, subscription types and store** - `a2820d1` (feat)
2. **Task 2: RC plugin, subscription guard, upgrade route, logout reset** - `fdf9ef1` (feat)

## Files Created/Modified

- `clients/vue/src/types/subscription.ts` - SubscriptionState interface
- `clients/vue/src/stores/subscription.ts` - Pinia store with fetchSubscription() and reset()
- `clients/vue/src/plugins/revenuecat.ts` - configureRevenueCat / isRevenueCatConfigured / resetRevenueCat helpers
- `clients/vue/src/pages/UpgradePage.vue` - Placeholder page (replaced in Plan 02)
- `clients/vue/package.json` - Added @revenuecat/purchases-js dependency
- `clients/vue/src/router/index.ts` - Added subscription guard and /upgrade route
- `clients/vue/src/stores/auth.ts` - Added subscription reset on logout

## Decisions Made

- RC SDK configured lazily inside `router.beforeEach` after auth hydration — `appUserId` is only known at that point, not during app boot
- Used plain exported functions for the RC plugin (not a Vue plugin object) — no install lifecycle needed
- `UpgradePage.vue` created as a stub with placeholder text; full `presentPaywall()` implementation deferred to Plan 02

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

Add `VITE_REVENUECAT_WEB_API_KEY` to `clients/vue/.env`:

```
VITE_REVENUECAT_WEB_API_KEY=your_rc_web_api_key_here
```

Without this variable, RC will log a warning and skip configuration (subscription features will not function).

## Known Stubs

- `clients/vue/src/pages/UpgradePage.vue` — Placeholder with "Loading plans..." text. Intentional stub; Plan 02 will replace with full RevenueCat `presentPaywall()` integration.

## Next Phase Readiness

- Subscription store, RC plugin, and route guard are complete
- Plan 02 can now build the `UpgradePage.vue` with `presentPaywall()` and the billing portal link using `managementUrl` from the subscription store

---
*Phase: 05-subscriptions-frontend*
*Completed: 2026-04-02*
