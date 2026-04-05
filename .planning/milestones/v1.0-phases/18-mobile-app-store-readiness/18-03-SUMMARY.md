---
plan: 18-03
status: complete
started: 2026-04-04
completed: 2026-04-04
---

## Summary

Implemented bottom tab navigation for mobile, 3-slide onboarding flow for first-time users, and splash-to-auth routing. Bottom tabs replace the MobileNav drawer and hamburger menu. Onboarding sets localStorage flag and routes to register. Splash screen holds until auth hydration completes on native.

## Key Files

### Created
- `clients/vue/src/components/BottomTabs.vue` — mobile bottom navigation with safe-area support
- `clients/vue/src/pages/OnboardingPage.vue` — 3-slide first-launch flow with swipe + skip

### Modified
- `clients/vue/src/layouts/AppLayout.vue` — replaced MobileNav with BottomTabs, added bottom padding
- `clients/vue/src/components/AppTopbar.vue` — removed hamburger menu and toggle-mobile-nav emit
- `clients/vue/src/router/index.ts` — added onboarding route, guard, splash dismissal
- `clients/vue/capacitor.config.ts` — set launchAutoHide: false
- `clients/vue/package.json` — added @capacitor/splash-screen dependency

## Verification
- TypeScript compiles clean (vue-tsc --noEmit)

## Decisions
- MobileNav.vue file kept in codebase (not deleted) but no longer imported/used
- Onboarding guard only intercepts login/register routes (not all guest routes)
- Splash dismissal uses one-time flag to avoid re-import on every navigation
- Bottom tabs use fixed positioning with safe-area-inset-bottom padding
