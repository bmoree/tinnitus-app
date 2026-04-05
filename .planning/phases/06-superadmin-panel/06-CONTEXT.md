# Phase 6: Superadmin Panel - Context

**Gathered:** 2026-04-03
**Status:** Ready for planning

<domain>
## Phase Boundary

A superadmin can manage users, override subscription state, impersonate any user, and monitor queue health via Filament at /admin. Non-superadmins cannot access /admin.

</domain>

<decisions>
## Implementation Decisions

### Role & Authorization Model
- `is_superadmin` boolean column on users table — simple flag, no heavy RBAC packages
- Filament panel gated via `canAccessPanel()` method on User model — Filament 3's native approach
- First superadmin seeded via `saas:install` artisan command (prompts for email) — aligns with Phase 12 DX goal
- `AdminPanelProvider` registered at `app/Providers/Filament/` — Filament 3 standard location

### Subscription Override & Ban Mechanics
- `subscription_override` enum column on users (`null`, `grant`, `revoke`) — admin can force-grant or force-revoke regardless of RevenueCat state
- `banned_at` timestamp + `ban_reason` text on users — nullable timestamp doubles as boolean check, preserves when
- Ban enforced at login (returns 403 with reason) AND via Sanctum middleware check (revokes active sessions)
- Impersonation via Filament's built-in session-based impersonation — no custom DB needed

### Filament Resource Design
- Single UserResource with relation managers for subscriptions — keeps admin focused
- ADM-06 (queue dashboard) satisfied by linking to Horizon dashboard from Filament nav — Horizon already installed
- Inline table actions: Override Subscription, Impersonate, Ban/Unban — one-click accessible
- ADM-05 (generation history) gets empty "Generations" relation manager with "Coming in Phase 8" placeholder

### Claude's Discretion
- Filament theme/branding customization
- Table column selection and filter design
- Subscription override form fields and validation
- Ban confirmation modal design

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- `User` model at `backend/app/Models/User.php` — has `subscription()` relation, `revenuecat_id`
- `Subscription` model at `backend/app/Models/Subscription.php` — status enum, entitlement_ids JSON
- `EnsureUserIsEntitled` middleware — entitlement gating pattern to extend for ban checks
- `HorizonServiceProvider` already registered — Horizon dashboard available at `/horizon`
- `RevenueCatService` singleton — subscription sync logic

### Established Patterns
- Laravel 11 middleware registration in `bootstrap/app.php`
- Providers registered in `bootstrap/providers.php`
- Single-action invokable controllers under `Api\V1\` namespace
- Auth guards: `web` (session) + `api` (sanctum)

### Integration Points
- User model needs: `is_superadmin`, `subscription_override`, `banned_at`, `ban_reason` columns
- `bootstrap/app.php` — register ban-check middleware
- `bootstrap/providers.php` — register Filament panel provider
- `User::subscription()` relation needs override logic integration
- Login controller needs ban check before token issuance

</code_context>

<specifics>
## Specific Ideas

No specific requirements — open to standard Filament approaches.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>
