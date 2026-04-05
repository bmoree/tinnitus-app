# Phase 17: Feature Toggle: Paid Mode Gate - Context

**Gathered:** 2026-04-04
**Status:** Ready for planning

<domain>
## Phase Boundary

Server-side feature flag (`PAID_MODE_ENABLED`) that controls whether the app operates in "paid mode." When disabled, all monetization surfaces (upgrade page, billing section, subscription hydration, entitlement middleware) are hidden or bypassed. When enabled, all existing paywall/subscription logic activates. A single artisan command flips the toggle.

</domain>

<decisions>
## Implementation Decisions

### Flag Mechanism
- **D-01:** Flag lives in `.env` as `PAID_MODE_ENABLED=false` (default), exposed via `config('app.paid_mode')` in `config/app.php`
- **D-02:** Convenience artisan commands `paid:enable` and `paid:disable` that edit `.env` and clear config cache in one step — matches `saas:install` DX pattern

### API Exposure
- **D-03:** Dedicated public `GET /api/v1/config` endpoint returns app-level config including `paid_mode: true/false`. Decoupled from auth — can be fetched before or after login. Does not piggyback on `/user` response.

### Client Behavior
- **D-04:** When paid mode is OFF, nav items marked `requiresPaidMode: true` are hidden from navigation
- **D-05:** Router guard redirects to `/dashboard` if a user navigates directly to a `requiresPaidMode` route when paid mode is OFF
- **D-06:** Routes still exist in the route table (no dynamic route registration) — only visibility and access are gated

### Middleware / API Enforcement
- **D-07:** When `paid_mode=false`, `EnsureUserIsEntitled` middleware becomes a no-op — all authenticated users pass regardless of subscription status. Features behind the paywall work for everyone in free mode.
- **D-08:** When `paid_mode=true`, `EnsureUserIsEntitled` enforces normally — existing 403 + redirect:/upgrade behavior activates

### Security (Critical)
- **D-09:** The `/api/v1/config` response is informational only — client uses it for UI decisions. ALL enforcement happens server-side in `EnsureUserIsEntitled` middleware. It is not possible to fake free mode client-side when paid mode is enabled on the server.
- **D-10:** The paid_mode flag is read from server config on every request (via middleware). Client-side state cannot bypass server-side checks.

### Scope of "Paid Mode OFF"
- **D-11:** Hide: Upgrade page + Upgrade nav item
- **D-12:** Hide: BillingSection in Settings page
- **D-13:** Skip: Subscription store hydration (`fetchSubscription()` not called in router guard)
- **D-14:** Keep: RevenueCat SDK initialization still loads (RC SDK is not disabled)

### Claude's Discretion
- Naming of the artisan commands (`paid:enable`/`paid:disable` vs alternatives)
- Structure of the `/api/v1/config` response (can include other app config if useful)
- How the client stores/caches the paid_mode value (Pinia store, composable, etc.)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Subscription System
- `backend/app/Http/Middleware/EnsureUserIsEntitled.php` — Entitlement gate middleware; D-07/D-08 modify its behavior based on paid_mode
- `backend/config/revenuecat.php` — RevenueCat config with entitlement mappings

### Client Navigation & Routing
- `clients/vue/src/nav.config.ts` — Nav item definitions; D-04 adds requiresPaidMode field
- `clients/vue/src/router/index.ts` — Route definitions and auth guards; D-05 adds paid mode guard
- `clients/vue/src/stores/subscription.ts` — Subscription store; D-13 conditionally skips hydration

### Affected UI Components
- `clients/vue/src/pages/UpgradePage.vue` — Upgrade/paywall page (hidden when paid mode OFF)
- `clients/vue/src/components/settings/BillingSection.vue` — Billing section (hidden when paid mode OFF)

### DX Patterns
- `backend/app/Console/Commands/SaasInstallCommand.php` — Reference for artisan command DX patterns (D-02)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `EnsureUserIsEntitled` middleware: Add early return when `config('app.paid_mode')` is false
- `nav.config.ts` NavItem interface: Already has `requiresSubscription` field — add `requiresPaidMode` similarly
- Router guard pattern: Existing `requiresAuth`/`requiresGuest` meta fields — `requiresPaidMode` follows same pattern

### Established Patterns
- `.env` + `config/app.php` for feature config (standard Laravel pattern)
- Artisan commands with `--force` flag and env validation (saas:install pattern)
- Router beforeEach guard checking meta fields for access control

### Integration Points
- `config/app.php` — new `paid_mode` key
- `.env` / `.env.example` — new `PAID_MODE_ENABLED` variable
- `EnsureUserIsEntitled::handle()` — early return check
- `nav.config.ts` — new `requiresPaidMode` field on Upgrade item
- `router/index.ts` beforeEach — new paid mode check
- Settings page — conditional rendering of BillingSection

</code_context>

<specifics>
## Specific Ideas

- Default to `PAID_MODE_ENABLED=false` so new template clones start in free mode
- The artisan command should be a quick one-liner toggle — matches the "single deploy or CLI command" use case described by the user
- Security enforcement is paramount: server-side middleware is the source of truth, client is cosmetic only

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 17-feature-toggle-paid-mode-gate*
*Context gathered: 2026-04-04*
