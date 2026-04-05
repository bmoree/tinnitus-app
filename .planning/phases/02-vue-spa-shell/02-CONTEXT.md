# Phase 2: Vue SPA Shell - Context

**Gathered:** 2026-04-02
**Status:** Ready for planning

<domain>
## Phase Boundary

Wire a Vue 3 SPA to the Laravel auth API: all auth pages (login, register, forgot password, reset password, email verification), base shadcn-style UI components, Pinia auth store, Axios client with auth interceptors, auth route guard, and a collapsible nav shell with a config-driven extensibility pattern.

Account settings, subscription UI, upgrade/pricing page, FCM bridge, and Capacitor config are out of scope for this phase.

</domain>

<decisions>
## Implementation Decisions

### Component Library

- **D-01:** Use **shadcn-vue (copy-paste)** for base components: Button, Input, Card, Toast, Modal, Badge. Install via shadcn-vue CLI — components land in `src/components/ui/`. Product devs own and modify their own copy — no locked external dependency.
- **D-02:** Base color theme: **Zinc (neutral gray)**. Easy for products to retheme via CSS variables.

### Auth State Management

- **D-03:** Auth state lives in a **Pinia store (`useAuthStore`)**. Confirms the PROJECT.md preference. Centralizes user + token state for cross-component access (route guard, nav, later subscription check).
- **D-04:** Store surface for Phase 2: `user`, `token`, `isAuthenticated` as state + `login`, `logout`, `fetchUser` as actions. Subscription state (`isSubscribed`, etc.) is deferred to Phase 4 as a separate store — no premature coupling.
- **D-05:** Token persisted in `localStorage` (carried forward from Phase 1, D-04). `useAuthStore` reads from localStorage on app boot to hydrate state before the router runs.

### Nav Shell

- **D-06:** Product devs add nav items via a **config array in `src/nav.config.ts`**: `{ label, icon, to, requiresAuth?, requiresSubscription? }[]`. Sidebar reads and renders from this array — no Vue primitive knowledge required.
- **D-07:** Desktop: **collapsible sidebar to icon-only** (toggle button). Mobile: **off-canvas drawer** (hamburger → shadcn Sheet component slides in from left). Standard SaaS layout pattern.

### Auth Form UX & Validation

- **D-08:** **Server errors only, displayed inline under each field.** Laravel returns 422 with field-level error messages. Axios response interceptor extracts errors and stores them in a local `errors` ref in the page component. No client-side validation library in Phase 2 — the server is the authority.
- **D-09:** On form submit: **button shows spinner + disabled, all form inputs disabled** until the request resolves. Prevents double-submission. Loading state managed via a local `loading` ref.

### Claude's Discretion

- Vue Router setup: history mode (HTML5), route file structure, lazy loading per-route
- Axios base URL, timeout, and error interceptor implementation details
- `fetchUser` call timing on app boot (in router beforeEach or in App.vue mounted)
- Page layout wrappers (AuthLayout vs AppLayout separation)
- Icon library for nav icons (Lucide Vue is the shadcn-vue default — use it)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Requirements

- `.planning/REQUIREMENTS.md` — SPA-01 through SPA-13 (Phase 2 requirements), SPA-11 (auth route guard), SPA-10 (Axios client)

### Product Specs

- `docs/PDR.md` — §3.1 Stack table (Vue 3, Vue Router, Tailwind, Axios, shadcn-style components), §3.2 Key architectural decisions (no Inertia.js, Capacitor compatibility rationale)
- `docs/implementation-plan.md` — Phase 2 section: frontend tasks and scope

### Prior Phase Context

- `.planning/phases/01-laravel-foundation/01-CONTEXT.md` — D-04 (localStorage token storage, Bearer injection via Axios) — this is the auth contract Phase 2 consumes

### Project Context

- `.planning/PROJECT.md` — Constraints (no Inertia.js, Capacitor compatibility), Key Decisions table (Pinia decision now confirmed)

No external ADRs or framework-specific specs referenced beyond the above.

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets

- None — greenfield repo. Phase 1 establishes the Laravel API that Phase 2 consumes. No Vue code exists yet.

### Established Patterns

- Token storage in `localStorage` (Phase 1 decision) — Vue SPA inherits this; no cookie-based auth
- PostgreSQL + Sail dev environment (Phase 1) — Phase 2 dev environment is the same `sail up`

### Integration Points

- Auth API endpoints from Phase 1: `POST /api/v1/auth/register`, `/login`, `/logout`, `/email/verify`, `/forgot-password`, `/reset-password`
- `GET /api/v1/user` — used by `fetchUser` action to hydrate auth store on app boot
- Phase 3 (Account Settings) will extend the AppLayout and add account settings pages on top of the nav shell built here
- Phase 4 (Subscriptions Backend) will add `isSubscribed` to auth store and a subscription route guard

</code_context>

<specifics>
## Specific Ideas

- Token flow (from Phase 1): login response → store token in `localStorage` → `useAuthStore` reads it → every Axios request carries `Authorization: Bearer {token}` automatically.
- shadcn-vue copy-paste means: `npx shadcn-vue@latest add button input card toast dialog badge` → files land in `src/components/ui/` and are owned by the project.
- Nav config pattern: product dev opens `src/nav.config.ts`, adds `{ label: 'Sessions', icon: 'MessageSquare', to: '/sessions' }` — done. No layout file edits needed.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>

---

*Phase: 02-vue-spa-shell*
*Context gathered: 2026-04-02*
