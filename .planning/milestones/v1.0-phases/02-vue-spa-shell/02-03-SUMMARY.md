---
phase: 02-vue-spa-shell
plan: 03
subsystem: ui
tags: [vue3, tailwindcss, shadcn-vue, pinia, vue-router, typescript, auth, spa]

requires:
  - phase: 02-vue-spa-shell/02-02
    provides: Pinia auth store, Vue Router, Axios client, nav config, and page stubs

provides:
  - AuthLayout centered card layout at src/layouts/AuthLayout.vue
  - AppLayout sidebar + topbar + content shell at src/layouts/AppLayout.vue
  - Collapsible sidebar with tooltip icon labels at src/components/AppSidebar.vue
  - Topbar with user name and sign out at src/components/AppTopbar.vue
  - Mobile Sheet drawer at src/components/MobileNav.vue
  - Login page with email/password form at src/pages/auth/LoginPage.vue
  - Register page with name/email/password form at src/pages/auth/RegisterPage.vue
  - Forgot password page at src/pages/auth/ForgotPasswordPage.vue
  - Reset password page reading token/email from URL at src/pages/auth/ResetPasswordPage.vue
  - Email verify informational page with resend button at src/pages/auth/EmailVerifyPage.vue
  - Dashboard empty state at src/pages/DashboardPage.vue
  - App.vue conditionally renders AuthLayout or AppLayout based on route.meta.layout

affects: [03-account-settings, all subsequent SPA plans consuming auth flow]

tech-stack:
  added: []
  patterns:
    - AuthLayout wraps all /login /register /forgot-password /reset-password /email/verify routes
    - AppLayout wraps all authenticated routes (/dashboard and future pages)
    - App.vue reads route.meta.layout to select layout component dynamically
    - Error handling pattern: clearErrors() + handleError(e) per page, 422 field errors inline, 403/network at form level
    - Loading state pattern: loading ref + disabled inputs + Loader2 spinner on submit button

key-files:
  created:
    - src/layouts/AuthLayout.vue
    - src/layouts/AppLayout.vue
    - src/components/AppSidebar.vue
    - src/components/AppTopbar.vue
    - src/components/MobileNav.vue
  modified:
    - src/App.vue
    - src/pages/auth/LoginPage.vue
    - src/pages/auth/RegisterPage.vue
    - src/pages/auth/ForgotPasswordPage.vue
    - src/pages/auth/ResetPasswordPage.vue
    - src/pages/auth/EmailVerifyPage.vue
    - src/pages/DashboardPage.vue

key-decisions:
  - "App.vue uses computed layout component (route.meta.layout === 'auth' → AuthLayout, else AppLayout) — no wrapper div needed"
  - "AppSidebar icon resolution via iconMap Record — avoids dynamic import complexity while keeping nav.config.ts purely data-driven"
  - "ForgotPassword shows success message in-place (form hidden after success) — prevents re-submit confusion and matches backend always-200 pattern"

patterns-established:
  - "Layout selection: route.meta.layout drives which layout wraps page content — add layout: 'app' or layout: 'auth' to route meta"
  - "Nav icons: add icon name to iconMap in AppSidebar.vue when adding new lucide icons to nav.config.ts"
  - "Form error handling: clearErrors() before submit, handleError(e) in catch — inline field errors from 422, form-level for everything else"

requirements-completed: [SPA-01, SPA-02, SPA-03, SPA-04, SPA-05, SPA-06, SPA-09]

duration: 7min
completed: 2026-04-02
---

# Phase 02 Plan 03: Auth Pages and Nav Shell Summary

**Five auth pages with inline server-error handling and loading states, AuthLayout/AppLayout shells, collapsible sidebar with tooltip labels, mobile Sheet drawer, and Dashboard empty state — all wired to Pinia auth store and Vue Router**

## Performance

- **Duration:** 7 min
- **Started:** 2026-04-02T10:38:48Z
- **Completed:** 2026-04-02T10:46:00Z
- **Tasks:** 2
- **Files modified:** 11

## Accomplishments

- AuthLayout (centered card, 400px max-width, "SaaS Starter" heading) and AppLayout (sidebar + topbar + content) implemented
- Collapsible sidebar: 220px expanded → 56px icon-only with Tooltip labels, 200ms ease transition, collapsed state persisted to localStorage
- Mobile nav as Sheet drawer from left, closes on route click, triggered by topbar hamburger
- All 5 auth pages: login, register, forgot-password, reset-password, email-verify — each with correct copy, loading state, and inline server error display
- Dashboard empty state with Card component ("Welcome" / "Your dashboard is ready.")
- App.vue updated to conditionally render AuthLayout or AppLayout based on `route.meta.layout`

## Task Commits

1. **Task 1: Create AuthLayout, AppLayout, Sidebar, Topbar, and MobileNav** - `cb594e7` (feat)
2. **Task 2: Build all auth pages and dashboard** - `8d44103` (feat)

## Files Created/Modified

- `src/layouts/AuthLayout.vue` - Centered card layout for all auth routes
- `src/layouts/AppLayout.vue` - Three-zone shell: collapsible sidebar + topbar + scrollable content
- `src/components/AppSidebar.vue` - Nav items from nav.config, collapse toggle, Tooltip on collapsed items
- `src/components/AppTopbar.vue` - App name, hamburger (mobile), user name + Sign out button
- `src/components/MobileNav.vue` - Sheet drawer from left with same nav items as sidebar
- `src/App.vue` - Conditionally renders AuthLayout or AppLayout via route.meta.layout computed
- `src/pages/auth/LoginPage.vue` - Email/password form, "Sign in to your account", 403 unverified-email handling
- `src/pages/auth/RegisterPage.vue` - Name/email/password/confirm form, "Create your account"
- `src/pages/auth/ForgotPasswordPage.vue` - Email form, always-200 success message shown in-place
- `src/pages/auth/ResetPasswordPage.vue` - Reads token/email from URL query, missing-link guard
- `src/pages/auth/EmailVerifyPage.vue` - Informational page, resend button calling /auth/email/resend
- `src/pages/DashboardPage.vue` - Card with "Welcome" heading and placeholder body text

## Decisions Made

- App.vue uses a computed that returns the layout component instance directly (no string-based dynamic component) — cleaner TypeScript and avoids global registration
- AppSidebar uses a static `iconMap` Record to resolve lucide icon names to components — keeps nav.config.ts a pure data array without component imports
- ForgotPassword hides the form after successful submit (shows success message in-place) — prevents double-submit and matches the backend's always-200 enumeration protection pattern

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## Known Stubs

None. All pages are fully implemented. The dashboard is intentionally minimal (empty state) per the plan spec — it is not a stub; it is the correct baseline for per-product extension.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- Complete auth flow UI is in place — Phase 3 (Account Settings) can add new pages using AppLayout directly
- Nav shell is config-driven — add entries to `src/nav.config.ts` and the sidebar + mobile drawer render them automatically
- All SPA requirements SPA-01 through SPA-06 and SPA-09 are satisfied
- TypeScript strict mode passing, Vite build clean

---
*Phase: 02-vue-spa-shell*
*Completed: 2026-04-02*

## Self-Check: PASSED

- FOUND: src/layouts/AuthLayout.vue
- FOUND: src/layouts/AppLayout.vue
- FOUND: src/components/AppSidebar.vue
- FOUND: src/components/AppTopbar.vue
- FOUND: src/components/MobileNav.vue
- FOUND: src/pages/auth/LoginPage.vue
- FOUND: src/pages/auth/RegisterPage.vue
- FOUND: src/pages/auth/ForgotPasswordPage.vue
- FOUND: src/pages/auth/ResetPasswordPage.vue
- FOUND: src/pages/auth/EmailVerifyPage.vue
- FOUND: src/pages/DashboardPage.vue
- FOUND commit: cb594e7 (Task 1)
- FOUND commit: 8d44103 (Task 2)
