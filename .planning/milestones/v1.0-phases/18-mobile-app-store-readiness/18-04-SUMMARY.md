---
plan: 18-04
status: complete
started: 2026-04-04
completed: 2026-04-04
---

## Summary

Wired frontend to backend config endpoint: created config Pinia store, added ToS/privacy checkbox on registration with config-driven URLs, added Help & Support section to settings with mailto link containing diagnostic info, and added config pre-fetch infrastructure in router for future ToS re-acceptance.

## Key Files

### Created
- `clients/vue/src/stores/config.ts` — Pinia store fetching/caching GET /api/v1/config
- `clients/vue/src/components/settings/HelpSection.vue` — mailto link with platform/user diagnostics

### Modified
- `clients/vue/src/types/auth.ts` — added tos_accepted and tos_version to RegisterData
- `clients/vue/src/pages/auth/RegisterPage.vue` — ToS checkbox with config-driven URLs
- `clients/vue/src/pages/SettingsPage.vue` — added HelpSection, config store fetch
- `clients/vue/src/router/index.ts` — config pre-fetch for authenticated routes

## Verification
- TypeScript compiles clean (vue-tsc --noEmit)

## Decisions
- Used native HTML checkbox instead of shadcn Checkbox (not yet installed)
- Support email sourced from config store, not hardcoded
- Config store caches after first fetch (no re-fetch on subsequent calls)
- ToS re-acceptance guard is infrastructure-only — full UI is per-product
