# Phase 4: Subscriptions Backend - Context

**Gathered:** 2026-04-02
**Status:** Ready for planning

<domain>
## Phase Boundary

RevenueCat webhook ingestion for mobile and web billing, subscription state cached locally for fast access control, and entitlement-based middleware gating premium routes. RevenueCat is the sole source of truth for plan configuration, products, entitlements, and trial/grace periods. Laravel only caches subscription state from webhooks.

Subscription frontend (upgrade page, Stripe checkout UI, billing portal, RC paywall), superadmin subscription management, and one-time purchase UI are out of scope for this phase.

</domain>

<decisions>
## Implementation Decisions

### Data Model

- **D-01:** **Separate `subscriptions` table** with user_id FK. Stores cached subscription state per user: product_id, entitlement_ids (JSON), store (APP_STORE/PLAY_STORE/RC_BILLING/STRIPE), status, period_type, purchased_at, expires_at, cancel_reason, original_transaction_id.
- **D-02:** **Separate `webhook_events` table** for idempotency. Stores event_id (unique index from RC's `event.id`), event_type, app_user_id, payload (JSON), processed_at. RevenueCat retries up to 5x with same event ID — deduplicate before processing.
- **D-03:** **`revenuecat_id` column on users table** — maps to RevenueCat's `original_app_user_id`.
- **D-04:** **Convenience accessors on User model** — `is_subscribed`, `plan`, `expires_at`, `trial_ends_at` delegate to the active subscription relationship. Matches SUB-09 requirements and provides clean DX for middleware, guards, and consuming code.
- **D-05:** **Entitlement-based access checks** — check `entitlements.active`, not subscription type. A lifetime purchase and monthly subscription can both unlock the same entitlement.

### Webhook Architecture

- **D-06:** **Async processing via queue job.** Webhook controller validates signature, stores raw event in `webhook_events`, returns 200 immediately, dispatches `ProcessRevenueCatWebhook` job. This avoids RC's 60s timeout.
- **D-07:** **Always verify via RC REST API** after processing. Every webhook job calls `GET /v1/subscribers/{app_user_id}` to confirm local state matches RevenueCat's truth. Small latency cost, big reliability gain for missed/delayed webhooks.
- **D-08:** **17 event types supported.** Key lifecycle events: INITIAL_PURCHASE, RENEWAL, CANCELLATION, EXPIRATION, UNCANCELLATION, BILLING_ISSUE, PRODUCT_CHANGE, SUBSCRIPTION_PAUSED, SUBSCRIPTION_EXTENDED, NON_RENEWING_PURCHASE (one-time), TRANSFER, TEMPORARY_ENTITLEMENT_GRANT, REFUND_REVERSED, INVOICE_ISSUANCE.

### Plans & Entitlement Configuration

- **D-09:** **No `config/plans.php`, no plans table.** RevenueCat is the sole source of truth for plan definitions, products, entitlements, offerings, trial durations, and grace periods. All managed via RC dashboard or RC MCP server.
- **D-10:** **`config/revenuecat.php` with env-backed entitlement mapping.** Maps semantic gate names to RC entitlement IDs via env vars. Example: `'entitlements' => ['premium' => env('RC_ENTITLEMENT_PREMIUM', 'pro')]`. Routes use `Route::middleware('entitled:premium')`. Products swap RC entitlement IDs per environment without touching code.
- **D-11:** SUB-01 requirement (`config/plans.php` seeded by `saas:install`) is **obsoleted** by this approach. Plans live in RevenueCat, not locally. REQUIREMENTS.md should be updated to reflect this.

### Middleware & Gating

- **D-12:** **`entitled` middleware** returns 403 with `{error: 'subscription_required', redirect: '/upgrade'}` when user lacks the required entitlement. SPA Axios interceptor handles the redirect (or triggers RC paywall — Phase 5 decision).
- **D-13:** **Any-of entitlement logic.** `entitled:premium,gold` passes if user has ANY listed entitlement. Covers tiered plans where higher tiers include lower-tier entitlements. Comma-separated syntax.
- **D-14:** **Queue driver switches to Redis** in this phase. Horizon installed and configured for webhook job processing and monitoring. Redis already in Sail services since Phase 1 (D-02).

### Claude's Discretion

- Webhook signature verification implementation details (HMAC approach per RC docs)
- Database transaction strategy for concurrent webhook processing
- Horizon queue configuration (workers, retries, timeouts)
- Migration column types and indexes beyond what's specified
- RevenueCat API client service class structure
- Error handling and logging strategy for failed webhook processing

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Requirements

- `.planning/REQUIREMENTS.md` — SUB-01 through SUB-11 (Phase 4 subscription requirements), DEVENV-03 (Redis for Horizon)

### RevenueCat Documentation

- RevenueCat Webhook Event Types: https://www.revenuecat.com/docs/integrations/webhooks/event-types-and-fields
- RevenueCat Webhooks Overview: https://www.revenuecat.com/docs/integrations/webhooks
- RevenueCat REST API v1: https://www.revenuecat.com/docs/api-v1
- RevenueCat Entitlements: https://www.revenuecat.com/docs/getting-started/entitlements
- RevenueCat Web Billing (for Phase 5 awareness): https://www.revenuecat.com/docs/web/web-billing/overview
- RevenueCat MCP Server: https://mcp.revenuecat.ai/mcp (25 CRUD operations for products/entitlements/offerings)

### Project Context

- `.planning/PROJECT.md` — Constraints: no Laravel Cashier, RevenueCat only
- `.planning/phases/01-laravel-foundation/01-CONTEXT.md` — D-02: Redis in Sail from day one; D-05: sync queue in Phase 1, Redis in Phase 4

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `app/Models/User.php` — Has `HasApiTokens`, `MustVerifyEmail`. Will add subscription relationship and convenience accessors.
- `app/Http/Controllers/Api/V1/Auth/` — Single-action invokable controllers pattern. Webhook controller should follow same pattern.
- `app/Http/Requests/Auth/` — Form request pattern for validation. Webhook request validation follows similar structure.

### Established Patterns
- Single-action invokable controllers under `Api\V1\` namespace
- API routes versioned under `/api/v1`
- Sanctum token-based auth (Bearer header)

### Integration Points
- `routes/api.php` — Webhook route (unauthenticated, signature-verified) + entitled middleware registration
- `app/Models/User.php` — Add `revenuecat_id`, subscription relationship, convenience accessors
- `config/revenuecat.php` — New config file for API keys, webhook secret, entitlement mapping
- `compose.yaml` / Sail config — Redis already present; add Horizon worker

</code_context>

<specifics>
## Specific Ideas

- **RevenueCat MCP** should be added to the developer's MCP config for managing products/entitlements/offerings during development — avoids needing the RC dashboard for configuration tasks
- **RevenueCat Web Billing SDK** (`@revenuecat/purchases-js`) is the intended web payment path (Phase 5) — backend should be compatible with `RC_BILLING` store type in webhooks
- **RC paywall** via `presentPaywall()` is a candidate for the subscription gate UX in Phase 5 — backend middleware just returns the 403 signal, frontend decides presentation

</specifics>

<deferred>
## Deferred Ideas

- **RevenueCat paywall integration** — `presentPaywall()` from Web SDK as the subscription gate UX. Belongs in Phase 5 (Subscriptions Frontend).
- **One-time purchase UI** — RC supports non-subscription products via NON_RENEWING_PURCHASE events. Backend handles the webhook in Phase 4, but UI is Phase 5.

</deferred>

---

*Phase: 04-subscriptions-backend*
*Context gathered: 2026-04-02*
