---
phase: 16-polish-and-template-readiness
plan: "02"
subsystem: vue-spa
tags: [frontend, accessibility, dx, refactor]
dependency_graph:
  requires: []
  provides:
    - useFormErrors composable for shared form error handling
    - NotFoundPage 404 page for unknown routes
    - VITE_APP_NAME configurable branding
  affects:
    - clients/vue/src/composables/
    - clients/vue/src/pages/auth/
    - clients/vue/src/components/settings/
    - clients/vue/src/router/
tech_stack:
  added: []
  patterns:
    - useFormErrors composable pattern for DRY error handling across forms
    - aria-live polite + role alert for accessible form errors
    - VITE_APP_NAME env var with SaaS Starter fallback for configurable branding
key_files:
  created:
    - clients/vue/src/composables/useFormErrors.ts
    - clients/vue/src/pages/NotFoundPage.vue
  modified:
    - clients/vue/src/router/index.ts
    - clients/vue/src/components/AppTopbar.vue
    - clients/vue/src/components/MobileNav.vue
    - clients/vue/src/layouts/AuthLayout.vue
    - clients/vue/src/pages/auth/LoginPage.vue
    - clients/vue/src/pages/auth/RegisterPage.vue
    - clients/vue/src/pages/auth/ForgotPasswordPage.vue
    - clients/vue/src/pages/auth/ResetPasswordPage.vue
    - clients/vue/src/components/settings/ProfileSection.vue
    - clients/vue/src/components/settings/PasswordSection.vue
  deleted:
    - clients/vue/src/types/subscription.ts
decisions:
  - "useFormErrors composable returns errors, formError, clearErrors, handleError — login preserves special 403 unverified email message via local wrapper"
  - "SubscriptionState type deleted — not imported by subscription store or any other file"
  - "Settings form components (ProfileSection, PasswordSection) also refactored since they contained the same duplicated error handling pattern"
metrics:
  duration: 3 minutes
  completed_date: "2026-04-04"
  tasks_completed: 2
  files_modified: 11
---

# Phase 16 Plan 02: Frontend Polish — Branding, 404, Accessibility Summary

Vue SPA template-ready polish: configurable VITE_APP_NAME branding in 3 locations, proper 404 page for catch-all route, shared useFormErrors composable extracted from 4 duplicated auth pages (+ 2 settings components), and aria-live accessibility added to all form error elements.

## Tasks Completed

| Task | Description | Commit |
|------|-------------|--------|
| 1 | useFormErrors composable, 404 page, branding env var | ae30774 |
| 2 | Wire useFormErrors into forms, add aria-live, remove unused type | f32ada6 |

## What Was Built

### useFormErrors Composable

`clients/vue/src/composables/useFormErrors.ts` — Exports `useFormErrors()` returning:
- `errors: Ref<Record<string, string[]>>` — field-level 422 validation errors
- `formError: Ref<string>` — general form-level error
- `clearErrors(): void` — resets both
- `handleError(err: unknown): void` — routes 422 to `errors`, 403 with message to `formError`, other 4xx to `formError`, network errors to fallback message

Login page preserves its special 403 handling (unverified email message) via a local wrapper that calls `handleError` for non-403 paths.

### 404 Page

`clients/vue/src/pages/NotFoundPage.vue` — Centered layout with "404" heading, "Page not found" subtitle, and "Back to Dashboard" RouterLink. Router catch-all now renders this component with `meta: { layout: 'auth' }` instead of redirecting to `/dashboard`.

### Configurable Branding

Three files now use `import.meta.env.VITE_APP_NAME || 'SaaS Starter'` instead of hardcoded strings:
- `AppTopbar.vue` — desktop app name in header
- `MobileNav.vue` — mobile sheet title
- `AuthLayout.vue` — logo above auth card

### Accessibility

All `<p v-if="formError"` and `<p v-if="errors.field?.length"` elements now have `role="alert" aria-live="polite"` across all 4 auth pages and 2 settings components.

### Dead Code Removed

`clients/vue/src/types/subscription.ts` (SubscriptionState interface) deleted — confirmed not imported by subscription store or any other file.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 2 - Missing Coverage] Settings components also refactored**
- **Found during:** Task 2
- **Issue:** Plan listed SettingsPage.vue but actual form error handling lives in ProfileSection.vue and PasswordSection.vue sub-components, which had identical duplicated patterns
- **Fix:** Refactored both settings components to use useFormErrors and added aria-live to their error elements
- **Files modified:** `clients/vue/src/components/settings/ProfileSection.vue`, `clients/vue/src/components/settings/PasswordSection.vue`

## Self-Check: PASSED
