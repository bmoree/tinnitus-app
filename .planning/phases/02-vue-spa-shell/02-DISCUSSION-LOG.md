# Phase 2: Vue SPA Shell - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-02
**Phase:** 02-vue-spa-shell
**Areas discussed:** Component library approach, Auth state management, Nav shell extensibility, Auth form UX & validation

---

## Component Library Approach

| Option | Description | Selected |
|--------|-------------|----------|
| shadcn-vue (copy-paste) | Install via shadcn-vue CLI, copy components into src/components/ui/. No locked dependency. | ✓ |
| Radix Vue + manual Tailwind | Use Radix Vue primitives for accessibility, write own styles. More control, more work. | |
| Plain Tailwind from scratch | No external primitives. Maximum control, maximum effort. Risk: a11y gaps. | |

**User's choice:** shadcn-vue (copy-paste)
**Notes:** Aligns with shadcn philosophy — product devs own and modify their copy.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Zinc (neutral gray) | Clean neutral palette, easy to retheme | ✓ |
| Slate | Cooler blue-gray tone | |
| You decide | Claude picks a neutral base | |

**User's choice:** Zinc
**Notes:** Easy for products to retheme via CSS variables.

---

## Auth State Management

| Option | Description | Selected |
|--------|-------------|----------|
| Pinia store (useAuthStore) | Centralizes user + token in reactive store. Easy cross-component access. | ✓ |
| Composable (useAuth) | No Pinia dependency. Module-level reactive refs. | |

**User's choice:** Pinia store
**Notes:** Confirms PROJECT.md preference.

---

| Option | Description | Selected |
|--------|-------------|----------|
| user, token, isAuthenticated + actions (Recommended) | Clean surface for Phase 2. Subscription deferred to Phase 4. | ✓ |
| user, token, isAuthenticated, isSubscribed + all actions | Include subscription now. Slightly premature. | |
| You decide | Claude designs the store surface. | |

**User's choice:** user, token, isAuthenticated + actions (login/logout/fetchUser)
**Notes:** Subscription state deferred to Phase 4 as a separate store.

---

## Nav Shell Extensibility

| Option | Description | Selected |
|--------|-------------|----------|
| Config array in nav.config.ts | Product dev edits one file. Simple and explicit. | ✓ |
| Provide/inject | Dynamic, requires Vue DI knowledge. | |
| Named slot in AppLayout | Flexible, requires layout internals knowledge. | |

**User's choice:** Config array in `src/nav.config.ts`
**Notes:** `{ label, icon, to, requiresAuth?, requiresSubscription? }[]` — straightforward for product devs.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Desktop: icon-only collapse. Mobile: off-canvas drawer. | Standard SaaS pattern. shadcn Sheet for mobile. | ✓ |
| Desktop: always visible. Mobile: off-canvas drawer. | Simpler, more screen real estate used. | |
| You decide | Claude picks a sensible layout. | |

**User's choice:** Desktop collapsible to icon-only, mobile off-canvas drawer

---

## Auth Form UX & Validation

| Option | Description | Selected |
|--------|-------------|----------|
| Server errors only, inline under each field | No client-side library. Server is authority. 422 → inline errors. | ✓ |
| Client-side Zod + server errors inline | Validate format pre-submit. Adds Zod dependency. | |
| VeeValidate + server errors inline | Full form library. More setup. | |

**User's choice:** Server errors only, displayed inline under each field
**Notes:** Laravel 422 response field errors surfaced via Axios interceptor into local `errors` ref.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Button spinner + disabled, inputs disabled | Standard anti-double-submit. Full form lockdown during request. | ✓ |
| Button spinner + disabled only | Simpler. Inputs stay editable. | |

**User's choice:** Button shows spinner + disabled, all form inputs disabled during submission

---

## Claude's Discretion

- Vue Router setup details (history mode, route file structure, lazy loading)
- Axios base URL, timeout, and error interceptor implementation
- `fetchUser` call timing on boot
- Page layout wrappers (AuthLayout vs AppLayout)
- Icon library (Lucide Vue — shadcn-vue default)

## Deferred Ideas

None — discussion stayed within phase scope.
