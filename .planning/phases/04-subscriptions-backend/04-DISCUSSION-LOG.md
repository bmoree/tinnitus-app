# Phase 4: Subscriptions Backend - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-02
**Phase:** 04-subscriptions-backend
**Areas discussed:** Subscription data model, Webhook architecture, Plans configuration, Middleware & gating

---

## Subscription Data Model

| Option | Description | Selected |
|--------|-------------|----------|
| Separate subscriptions table | subscriptions table with user_id FK. Cleaner separation, supports history, easier to model one-time purchases. | ✓ |
| Columns on users table | Add plan, trial_ends_at, expires_at directly to users. Simpler queries, fewer joins. | |
| You decide | Claude picks based on requirements. | |

**User's choice:** Separate subscriptions table
**Notes:** Research confirmed RevenueCat recommends this pattern — RC is source of truth, backend caches state.

### Follow-up: User Model API

| Option | Description | Selected |
|--------|-------------|----------|
| Convenience accessors on User | User->is_subscribed, User->plan delegate to subscription relationship. | ✓ |
| Always via relationship | User->subscription->is_active. More explicit but verbose. | |

**User's choice:** Convenience accessors on User (Recommended)
**Notes:** Matches SUB-09 requirements exactly.

---

## Webhook Architecture

| Option | Description | Selected |
|--------|-------------|----------|
| Async via queue job | Validate signature, store event, return 200, dispatch job. | ✓ |
| Synchronous processing | Everything inline — risks 60s timeout. | |
| You decide | Claude picks. | |

**User's choice:** Async via queue job
**Notes:** RevenueCat recommends this approach. 60s timeout for synchronous is risky.

### Follow-up: API Verification

| Option | Description | Selected |
|--------|-------------|----------|
| Always verify | Every webhook job calls GET /v1/subscribers. | ✓ |
| Only on critical events | Verify only INITIAL_PURCHASE and EXPIRATION. | |
| No verification | Trust webhooks entirely. | |

**User's choice:** Always verify (Recommended)
**Notes:** Small latency cost, big reliability gain.

---

## Plans Configuration

| Option | Description | Selected |
|--------|-------------|----------|
| Plans + entitlements only | config/plans.php defines plan slug, RC entitlement ID, trial/grace days. No feature flags. | |
| Plans with feature flags | config/plans.php includes features array per plan. | |
| You decide | Claude picks. | |

**User's choice:** Plans + entitlements only (initially selected)

### Follow-up: Plan Storage — PIVOTED

User challenged the premise: "it feels like we are now storing config for something that can (and should?) be managed in revenuecat already." RevenueCat manages products, entitlements, offerings, trial durations — duplicating locally creates drift risk.

**Revised decision:** No config/plans.php, no plans table. RevenueCat is sole source of truth. Only a lightweight entitlement-to-gate mapping in config/revenuecat.php with env vars.

| Option | Description | Selected |
|--------|-------------|----------|
| config/revenuecat.php with env vars | Maps semantic gates to RC entitlement IDs via env vars. Products swap IDs per environment. | ✓ |
| Direct RC entitlement IDs in routes | Routes use RC IDs directly. Simpler but couples to RC dashboard config. | |
| You decide | Claude picks. | |

**User's choice:** config/revenuecat.php with env vars
**Notes:** User identified the gap: entitlements need to map to local authorization gates. Env vars provide per-environment flexibility.

---

## Middleware & Gating

| Option | Description | Selected |
|--------|-------------|----------|
| JSON redirect response | Return 403 with {error: 'subscription_required', redirect: '/upgrade'}. | ✓ |
| HTTP 402 Payment Required | Return 402 status. SPA maps to upgrade redirect. | |
| You decide | Claude picks. | |

**User's choice:** JSON redirect response — with note about RevenueCat paywall
**Notes:** User suggested RC paywall via presentPaywall() as alternative to redirect. Deferred to Phase 5 (frontend). Backend just returns the 403 signal.

### Follow-up: Multi-Entitlement Support

| Option | Description | Selected |
|--------|-------------|----------|
| Any-of logic | entitled:premium,gold passes if user has ANY listed entitlement. | ✓ |
| Both any-of and all-of | Two middleware variants. More flexible but complex. | |
| Single entitlement only | One entitlement per middleware. Stack for multiple. | |

**User's choice:** Any-of logic (Recommended)
**Notes:** Covers tiered plans where higher tiers include lower-tier entitlements.

---

## Claude's Discretion

- Webhook signature verification implementation details
- Database transaction strategy for concurrent webhooks
- Horizon queue configuration
- Migration column types and indexes
- RevenueCat API client service class structure
- Error handling and logging for failed webhook processing

## Deferred Ideas

- RevenueCat paywall integration (presentPaywall) — Phase 5
- One-time purchase UI — Phase 5
