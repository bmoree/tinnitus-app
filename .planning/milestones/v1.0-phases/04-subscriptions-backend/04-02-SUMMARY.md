---
phase: 04-subscriptions-backend
plan: 02
subsystem: payments
tags: [revenuecat, subscriptions, webhooks, queue, eloquent]

# Dependency graph
requires:
  - phase: 04-01
    provides: migrations for subscriptions and webhook_events tables, revenuecat.php config, Horizon supervisor config
provides:
  - Subscription Eloquent model with status constants, casts, isActive/isTrial/hasEntitlement helpers
  - WebhookEvent Eloquent model with idempotency support
  - User model subscription relationship (hasOne active, hasMany all) and is_subscribed/plan/expires_at/trial_ends_at/hasEntitlement accessors
  - RevenueCatService with getSubscriber REST API client and verifyAndSyncSubscription sync
  - ProcessRevenueCatWebhook queue job handling 14 event types with DB transaction, ShouldBeUnique, exponential backoff, RC verification
  - RevenueCatWebhookController with signature verification, idempotency check, raw event storage, async job dispatch
  - POST /api/v1/webhooks/revenuecat route (unauthenticated, signature-verified)
affects: [04-03, middleware, subscription-gating, account-settings]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - RevenueCat webhook ingestion via Authorization header secret verification
    - Store-then-dispatch pattern: persist raw event before async processing for durability
    - DB transaction wrapping all subscription state changes from webhook events
    - RC REST API verification call after every webhook (truth reconciliation)
    - Semantic entitlement gate names resolved via config/revenuecat.php entitlements map

key-files:
  created:
    - backend/app/Models/Subscription.php
    - backend/app/Models/WebhookEvent.php
    - backend/app/Services/RevenueCatService.php
    - backend/app/Jobs/ProcessRevenueCatWebhook.php
    - backend/app/Http/Controllers/Api/V1/Webhook/RevenueCatWebhookController.php
  modified:
    - backend/app/Models/User.php
    - backend/app/Providers/AppServiceProvider.php
    - backend/routes/api.php

key-decisions:
  - "RevenueCatWebhookController verifies Authorization header against REVENUECAT_WEBHOOK_SECRET (not HMAC) — matches RC's simple shared secret approach"
  - "ProcessRevenueCatWebhook implements ShouldBeUnique with webhookEventId as uniqueId — prevents duplicate job processing in addition to DB idempotency"
  - "verifyAndSyncSubscription called after every webhook event — RC REST API is the source of truth, local state is a cache"

patterns-established:
  - "Webhook idempotency: unique event_id index in webhook_events table + ShouldBeUnique job"
  - "User.subscription() returns only active/grace/billing-retry subscriptions via constrained hasOne"
  - "User.hasEntitlement() resolves semantic names (e.g. 'premium') via config mapping to RC entitlement IDs"

requirements-completed: [SUB-02, SUB-03, SUB-04, SUB-05, SUB-06, SUB-09]

# Metrics
duration: 12min
completed: 2026-04-02
---

# Phase 04 Plan 02: Subscriptions Backend Summary

**RevenueCat webhook ingestion pipeline with Subscription/WebhookEvent models, async queue job handling 14 event types, REST API verification sync, and User model subscription accessors**

## Performance

- **Duration:** ~12 min
- **Started:** 2026-04-02T13:40:00Z
- **Completed:** 2026-04-02T13:52:00Z
- **Tasks:** 5
- **Files modified:** 7

## Accomplishments

- Subscription and WebhookEvent Eloquent models with proper casts, constants, and helper methods
- User model enhanced with revenuecat_id, subscription relationship, and 5 convenience accessors (is_subscribed, plan, expires_at, trial_ends_at, hasEntitlement)
- RevenueCatService with HTTP client (timeout, retry, RC API base URL) and subscriber sync that reconciles local state against RC's truth
- ProcessRevenueCatWebhook handles all 14 RC event types atomically with DB transactions, ShouldBeUnique dedup, exponential backoff, and post-processing RC verification
- Webhook controller with Authorization header verification, idempotency check, store-then-dispatch pattern; wired at POST /api/v1/webhooks/revenuecat outside auth:sanctum

## Task Commits

Each task was committed atomically:

1. **Task 1: Subscription and WebhookEvent models** - `e3631a4` (feat)
2. **Task 2: User model subscription relationship and accessors** - `57cac15` (feat)
3. **Task 3: RevenueCatService** - `86f7b4c` (feat)
4. **Task 4: ProcessRevenueCatWebhook queue job** - `dbc2c14` (feat)
5. **Task 5: Webhook controller and route** - `04d769b` (feat)

## Files Created/Modified

- `backend/app/Models/Subscription.php` - Eloquent model with status/store/period constants, entitlement_ids array cast, isActive/isTrial/hasEntitlement helpers
- `backend/app/Models/WebhookEvent.php` - Eloquent model with payload array cast and isProcessed helper
- `backend/app/Models/User.php` - Added revenuecat_id fillable/hidden, subscription()/subscriptions() relationships, is_subscribed/plan/expires_at/trial_ends_at accessors, hasEntitlement method
- `backend/app/Services/RevenueCatService.php` - HTTP client for RC REST API with getSubscriber and verifyAndSyncSubscription
- `backend/app/Jobs/ProcessRevenueCatWebhook.php` - Queue job for all 14 RC event types with ShouldBeUnique, DB transaction, exponential backoff
- `backend/app/Http/Controllers/Api/V1/Webhook/RevenueCatWebhookController.php` - Webhook ingestion with signature verification, idempotency, store-then-dispatch
- `backend/app/Providers/AppServiceProvider.php` - RevenueCatService registered as singleton
- `backend/routes/api.php` - Added POST webhooks/revenuecat route outside auth:sanctum group

## Decisions Made

- RevenueCatWebhookController uses Authorization header comparison (not HMAC) — matches RevenueCat's simple shared secret approach where the full header value is the secret
- ProcessRevenueCatWebhook implements both DB idempotency (unique event_id) and ShouldBeUnique job dedup for defense-in-depth against duplicate processing
- verifyAndSyncSubscription is called after every webhook event to reconcile local state with RC's REST API truth — this means local subscriptions table is always consistent even if webhook events are partially out of order

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required. RC credentials are configured via .env (REVENUECAT_API_KEY, REVENUECAT_WEBHOOK_SECRET).

## Next Phase Readiness

- Plan 03 can now implement HasActiveSubscription middleware using User.is_subscribed and User.hasEntitlement('premium')
- Webhook endpoint is live at POST /api/v1/webhooks/revenuecat for RC dashboard configuration
- RevenueCatService singleton is injectable in any controller or job for subscriber lookups

---
*Phase: 04-subscriptions-backend*
*Completed: 2026-04-02*

## Self-Check: PASSED

- FOUND: backend/app/Models/Subscription.php
- FOUND: backend/app/Models/WebhookEvent.php
- FOUND: backend/app/Services/RevenueCatService.php
- FOUND: backend/app/Jobs/ProcessRevenueCatWebhook.php
- FOUND: backend/app/Http/Controllers/Api/V1/Webhook/RevenueCatWebhookController.php
- FOUND commit e3631a4: feat(04-02): add Subscription and WebhookEvent Eloquent models
- FOUND commit 57cac15: feat(04-02): add subscription relationship and accessors to User model
- FOUND commit 86f7b4c: feat(04-02): add RevenueCatService with subscriber sync
- FOUND commit dbc2c14: feat(04-02): add ProcessRevenueCatWebhook queue job
- FOUND commit 04d769b: feat(04-02): add RevenueCat webhook controller and route
