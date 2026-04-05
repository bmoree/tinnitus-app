---
phase: 10-mobile-capacitor
plan: "01"
subsystem: mobile
tags: [capacitor, ios, android, safe-area, status-bar, back-button]
dependency_graph:
  requires: []
  provides: [capacitor-scaffold, mobile-build-script, native-platform-helpers]
  affects: [clients/vue]
tech_stack:
  added:
    - "@capacitor/core ^8.3.0"
    - "@capacitor/cli ^8.3.0"
    - "@capacitor/ios ^8.3.0"
    - "@capacitor/android ^8.3.0"
    - "@capacitor/app ^8.1.0"
    - "@capacitor/status-bar ^8.0.2"
    - "@capacitor/network ^8.0.1"
  patterns:
    - "Capacitor native bridge initialized in main.ts after app.mount()"
    - "isNative() guard pattern — all native code no-ops on web"
    - "CSS env(safe-area-inset-*) with viewport-fit=cover for notch/home-indicator support"
    - "CAPACITOR=true env var switches Vite base to '' for file:// protocol"
key_files:
  created:
    - clients/vue/capacitor.config.ts
    - clients/vue/src/lib/capacitor.ts
  modified:
    - clients/vue/package.json
    - clients/vue/vite.config.ts
    - clients/vue/index.html
    - clients/vue/src/assets/index.css
    - clients/vue/src/main.ts
    - clients/vue/src/layouts/AppLayout.vue
    - clients/vue/.gitignore
decisions:
  - "Capacitor packages added to dependencies (not devDependencies) — required at runtime for native bridge"
  - "initCapacitor() called after app.mount() — router must be mounted before registering back button listener"
  - "capacitor.config.ts uses process.env.CAPACITOR_SERVER_URL — unset in prod, set to local Vite URL for live reload dev"
  - "ios/ and android/ added to clients/vue/.gitignore — native projects are generated artifacts, not source"
  - "Vite base '' (empty string) for Capacitor build — empty string means relative paths for file:// protocol"
metrics:
  duration_minutes: 2
  completed_date: "2026-04-03T13:40:33Z"
  tasks_completed: 2
  tasks_total: 2
  files_created: 2
  files_modified: 7
---

# Phase 10 Plan 01: Capacitor Mobile Foundation Summary

**One-liner:** Capacitor installed in clients/vue/ with native platform helpers (StatusBar, Android back button), safe area CSS via env() vars, and a build:mobile script wrapping Vite + cap sync.

## Tasks Completed

| Task | Name | Commit | Files |
|------|------|--------|-------|
| 1 | Install Capacitor and configure native project scaffold | 6b839dd | package.json, capacitor.config.ts, vite.config.ts, index.html, index.css, .gitignore |
| 2 | Create capacitor.ts platform helper with StatusBar and Android back button | a978959 | src/lib/capacitor.ts, src/main.ts, src/layouts/AppLayout.vue |

## What Was Built

- **Capacitor packages installed:** `@capacitor/core`, `@capacitor/cli`, `@capacitor/ios`, `@capacitor/android`, `@capacitor/app`, `@capacitor/status-bar`, `@capacitor/network` — all at ^8.x
- **`capacitor.config.ts`:** App ID `com.saas.starter`, webDir `dist`, StatusBar and SplashScreen plugin defaults, optional `CAPACITOR_SERVER_URL` for live reload
- **`vite.config.ts`:** Added `base: process.env.CAPACITOR === 'true' ? '' : '/'` — relative asset paths for Capacitor's `file://` protocol, no change to web behavior
- **`package.json`:** `build:mobile`, `cap:ios`, `cap:android` scripts added
- **`index.html`:** viewport meta updated to include `viewport-fit=cover`
- **`index.css`:** body now has `env(safe-area-inset-*)` padding on all four sides — handles iOS notch and home indicator
- **`src/lib/capacitor.ts`:** Exports `isPlatform()`, `isNative()`, `initCapacitor(router)` — StatusBar configured per platform, Android back button navigates router.back() / exitApp()
- **`src/main.ts`:** `initCapacitor(router)` called after `app.mount()` — no-op on web
- **`AppLayout.vue`:** Main content area updated to `p-4 sm:p-8` for mobile-friendly spacing
- **`clients/vue/.gitignore`:** `ios/` and `android/` added — native projects generated on device, not committed

## Deviations from Plan

None — plan executed exactly as written.

Note: Per the important context, `npx cap add ios` and `npx cap add android` were NOT run (require Xcode/Android Studio). The user runs these after installing platform toolchains.

## Self-Check: PASSED

All created files exist on disk. All task commits verified in git log.

## Known Stubs

None — all Capacitor bridge code is fully wired. The `CAPACITOR_SERVER_URL` env var is intentionally optional (empty in production).
