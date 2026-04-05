---
phase: 02-vue-spa-shell
plan: 02
subsystem: ui
tags: [vue3, vue-router, pinia, axios, typescript, auth, spa]

requires:
  - phase: 02-vue-spa-shell/02-01
    provides: Vue 3 SPA foundation with Vite, TypeScript, Tailwind, pinia and axios in dependencies

provides:
  - Axios HTTP client at src/lib/axios exports api with Bearer token injection and 401 redirect
  - Pinia auth store at src/stores/auth exports useAuthStore with login/logout/fetchUser/hydrate
  - Auth type definitions at src/types/auth (User, LoginCredentials, RegisterData, etc.)
  - Vue Router with history mode, lazy-loaded routes, and auth guard at src/router/index.ts
  - Nav config array at src/nav.config.ts (config-driven extensibility pattern)
  - Placeholder page stubs for all auth and dashboard routes

affects: [02-03, 03-account-settings, all subsequent SPA plans consuming auth state or routing]

tech-stack:
  added: []
  patterns:
    - Axios instance singleton exported from src/lib/axios — imported as `api` throughout codebase
    - Pinia setup store (not options API) for auth state — useAuthStore()
    - Vue Router history mode with beforeEach guard for auth/guest route protection
    - localStorage for token + user hydration on app boot (fast restore before API check)
    - Page stubs under src/pages/{auth/,}*.vue — stub pattern for router-resolvable components

key-files:
  created:
    - src/types/auth.ts
    - src/lib/axios.ts
    - src/stores/auth.ts
    - src/router/index.ts
    - src/nav.config.ts
    - src/pages/auth/LoginPage.vue
    - src/pages/auth/RegisterPage.vue
    - src/pages/auth/ForgotPasswordPage.vue
    - src/pages/auth/ResetPasswordPage.vue
    - src/pages/auth/EmailVerifyPage.vue
    - src/pages/DashboardPage.vue
  modified:
    - src/main.ts
    - src/App.vue

key-decisions:
  - "window.location.href used in 401 interceptor (not router.push) to avoid circular import between axios and router/store"
  - "Page stubs are intentional placeholders — full auth page implementations deferred to Plan 02-03"
  - "isAuthenticated computed as !!token && !!user — both must exist for true auth (token alone is insufficient)"

patterns-established:
  - "API calls: import { api } from '@/lib/axios' — never raw axios"
  - "Auth state: import { useAuthStore } from '@/stores/auth' — single source of truth"
  - "Route meta: requiresAuth=true gates routes; requiresGuest=true redirects authenticated users"

requirements-completed: [SPA-10, SPA-11]

duration: 2min
completed: 2026-04-02
---

# Phase 02 Plan 02: Auth Plumbing Summary

**Axios client with Bearer token injection and 401 redirect, Pinia auth store with login/logout/fetchUser/hydrate, and Vue Router with auth guard — full auth data flow wired from localStorage to API to route protection**

## Performance

- **Duration:** 2 min
- **Started:** 2026-04-02T10:34:50Z
- **Completed:** 2026-04-02T10:36:39Z
- **Tasks:** 2
- **Files modified:** 13

## Accomplishments

- Axios `api` singleton configured with Bearer token injection from localStorage and 401 auto-redirect to /login
- Pinia auth store with login, logout, fetchUser, forgotPassword, resetPassword, and hydrate actions
- Vue Router in history mode with beforeEach guard: unauthenticated users redirected to /login, authenticated users redirected away from guest routes
- All 6 auth + dashboard route stubs in place so the router can resolve all lazy imports

## Task Commits

1. **Task 1: Create auth types, Axios client, and Pinia auth store** - `858933d` (feat)
2. **Task 2: Create Vue Router with auth guard, nav config, and wire into main.ts** - `8e6facf` (feat)

## Files Created/Modified

- `src/types/auth.ts` - User, LoginCredentials, RegisterData, ForgotPasswordData, ResetPasswordData interfaces
- `src/lib/axios.ts` - Axios instance with request interceptor (Bearer token) and response interceptor (401 redirect)
- `src/stores/auth.ts` - Pinia auth store: user/token state, isAuthenticated computed, login/logout/fetchUser/hydrate actions
- `src/router/index.ts` - Vue Router with createWebHistory, 8 routes, beforeEach auth guard
- `src/nav.config.ts` - NavItem interface and navItems array (LayoutDashboard entry)
- `src/main.ts` - Updated to wire createPinia() and router into app
- `src/App.vue` - Updated to render `<router-view />`
- `src/pages/auth/LoginPage.vue` - Stub
- `src/pages/auth/RegisterPage.vue` - Stub
- `src/pages/auth/ForgotPasswordPage.vue` - Stub
- `src/pages/auth/ResetPasswordPage.vue` - Stub
- `src/pages/auth/EmailVerifyPage.vue` - Stub
- `src/pages/DashboardPage.vue` - Stub

## Decisions Made

- Used `window.location.href = '/login'` in the 401 interceptor rather than `router.push()` to avoid a circular dependency between axios.ts and router/index.ts (which imports from stores/auth.ts which imports from axios.ts). A 401 warrants a full navigation reset so this is also semantically correct.
- `isAuthenticated` is computed as `!!token.value && !!user.value` — a token alone does not constitute a valid session; the user object must also be hydrated. This prevents stale-token false positives.

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## Known Stubs

The following page stubs exist intentionally — they are placeholder components that allow the router to resolve all lazy imports. Full implementations are deferred to Plan 02-03:

- `src/pages/auth/LoginPage.vue` — renders `<div>Login</div>`, will be replaced in 02-03
- `src/pages/auth/RegisterPage.vue` — renders `<div>Register</div>`, will be replaced in 02-03
- `src/pages/auth/ForgotPasswordPage.vue` — renders `<div>Forgot Password</div>`, will be replaced in 02-03
- `src/pages/auth/ResetPasswordPage.vue` — renders `<div>Reset Password</div>`, will be replaced in 02-03
- `src/pages/auth/EmailVerifyPage.vue` — renders `<div>Email Verify</div>`, will be replaced in 02-03
- `src/pages/DashboardPage.vue` — renders `<div>Dashboard</div>`, will be replaced in a future plan

These stubs do not prevent this plan's goal (auth plumbing) from being achieved. The routing and auth guard infrastructure is fully functional.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- Auth plumbing is complete — Plan 02-03 (auth pages) can import `useAuthStore` and `api` directly
- Nav config pattern established — Plan 02-03 nav shell reads from `navItems` in src/nav.config.ts
- All routes defined — 02-03 only needs to replace stub content with real form implementations
- TypeScript strict mode passing, Vite build clean

---
*Phase: 02-vue-spa-shell*
*Completed: 2026-04-02*

## Self-Check: PASSED

- FOUND: src/types/auth.ts
- FOUND: src/lib/axios.ts
- FOUND: src/stores/auth.ts
- FOUND: src/router/index.ts
- FOUND: src/nav.config.ts
- FOUND: src/main.ts
- FOUND: src/App.vue
- FOUND: src/pages/auth/LoginPage.vue
- FOUND: src/pages/DashboardPage.vue
- FOUND: .planning/phases/02-vue-spa-shell/02-02-SUMMARY.md
- FOUND commit: 858933d (Task 1)
- FOUND commit: 8e6facf (Task 2)
