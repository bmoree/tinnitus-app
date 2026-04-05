---
phase: 14-correctness-fixes
plan: 02
subsystem: vue-frontend
tags: [correctness, echo, mobilenav, auth, axios, push]
dependency_graph:
  requires: []
  provides: [echo-auth-on-login, mobilenav-icons, delete-account-cleanup, spa-401-redirect, push-cleanup]
  affects: [clients/vue/src/stores/auth.ts, clients/vue/src/components/MobileNav.vue, clients/vue/src/lib/axios.ts, clients/vue/src/lib/push.ts]
tech_stack:
  added: []
  patterns: [lazy-dynamic-import, listener-handle-cleanup]
key_files:
  created: []
  modified:
    - clients/vue/src/stores/auth.ts
    - clients/vue/src/components/MobileNav.vue
    - clients/vue/src/lib/axios.ts
    - clients/vue/src/lib/push.ts
decisions:
  - "updateEchoAuth called after localStorage.setItem in login() so Echo private channel auth header uses the fresh token immediately"
  - "deleteAccount mirrors logout cleanup: subscriptionStore.reset() + resetRevenueCat() to prevent leaked subscription state"
  - "401 interceptor uses lazy dynamic import of router to avoid circular dependency (axios <-> auth store)"
  - "Push listener handles stored at module level; cleanupPushNotifications() resets them and clears pushInitialized flag"
metrics:
  duration: 3 minutes
  completed: 2026-04-04T13:21:01Z
  tasks_completed: 2
  files_modified: 4
---

# Phase 14 Plan 02: Frontend Correctness Fixes Summary

Four targeted fixes: Echo auth token on login, MobileNav icon map completeness, account deletion subscription cleanup, and SPA-preserving 401 redirect via router.push with lazy import.

## Tasks Completed

| # | Task | Commit | Files |
|---|------|--------|-------|
| 1 | Fix Echo auth, MobileNav icons, deleteAccount cleanup | af0ca07 | auth.ts, MobileNav.vue |
| 2 | Fix 401 interceptor and push listener cleanup | 333dbd6 | axios.ts, push.ts |

## Changes Made

### auth.ts
- Added `import { updateEchoAuth } from '@/lib/echo'`
- `login()`: calls `updateEchoAuth()` after `localStorage.setItem('auth_token', ...)`, before `fetchUser()`
- `deleteAccount()`: added `subscriptionStore.reset()` and `resetRevenueCat()` after localStorage cleanup (mirrors logout)

### MobileNav.vue
- Extended lucide import: `import { LayoutDashboard, Settings, Sparkles } from 'lucide-vue-next'`
- Updated `iconMap` to include `Settings` and `Sparkles` entries

### axios.ts
- Replaced `window.location.href = '/login'` with lazy dynamic `import('@/router/index')` + `router.push('/login')`
- Added route name guard: skips redirect if already on `login` route to prevent redirect loops

### push.ts
- Added module-level `registrationHandle` and `actionHandle` variables
- `addListener` calls are now `await`ed and assigned to handles
- Exported `cleanupPushNotifications()`: removes both listeners, resets handles and `pushInitialized`

## Deviations from Plan

None — plan executed exactly as written.

## Self-Check: PASSED

- clients/vue/src/stores/auth.ts: exists, contains `updateEchoAuth` (2 occurrences), `subscriptionStore.reset()` in deleteAccount
- clients/vue/src/components/MobileNav.vue: exists, contains `Settings` and `Sparkles` in iconMap
- clients/vue/src/lib/axios.ts: exists, contains `router.push`, 0 occurrences of `window.location.href`
- clients/vue/src/lib/push.ts: exists, exports `cleanupPushNotifications`
- Commits af0ca07 and 333dbd6 verified in git log
