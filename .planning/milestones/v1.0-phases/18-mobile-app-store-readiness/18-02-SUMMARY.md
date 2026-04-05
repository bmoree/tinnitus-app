---
plan: 18-02
status: complete
started: 2026-04-04
completed: 2026-04-04
---

## Summary

Added mobile UX polish features: Capacitor keyboard handling with Body resize mode, global offline connectivity banner with auto-dismiss, reusable skeleton loading components, and Restore Purchases button on the upgrade page.

## Key Files

### Created
- `clients/vue/src/components/OfflineBanner.vue` — network status banner (native + web)
- `clients/vue/src/components/SkeletonCard.vue` — reusable skeleton card with animate-pulse
- `clients/vue/src/components/SkeletonList.vue` — renders multiple SkeletonCards

### Modified
- `clients/vue/package.json` — added @capacitor/keyboard dependency
- `clients/vue/src/lib/capacitor.ts` — keyboard resize mode in initCapacitor()
- `clients/vue/src/App.vue` — mounted OfflineBanner globally
- `clients/vue/src/pages/DashboardPage.vue` — added skeleton loading state
- `clients/vue/src/pages/SettingsPage.vue` — added skeleton loading state
- `clients/vue/src/pages/UpgradePage.vue` — added skeleton + restore purchases button

## Verification
- TypeScript compiles clean (vue-tsc --noEmit)

## Decisions
- OfflineBanner uses both Capacitor Network plugin and browser events for cross-platform support
- Skeleton widths cycle through full/2-3/1-2 pattern for visual variety
- Restore purchases uses toast feedback instead of inline error messages
