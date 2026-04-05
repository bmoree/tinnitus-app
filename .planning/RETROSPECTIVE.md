# Project Retrospective

*A living document updated after each milestone. Lessons feed forward into future planning.*

## Milestone: v1.0 — MVP

**Shipped:** 2026-04-05
**Phases:** 20 | **Plans:** 52 | **Tasks:** 71

### What Was Built
- Full auth + account management (Sanctum, email verification, password reset)
- RevenueCat subscription pipeline (webhooks, Web Billing, paid-mode toggle)
- Filament superadmin panel (user mgmt, impersonation, ban, queue dashboard)
- File storage (DO Spaces), async AI job pipeline, Reverb WebSockets
- Capacitor mobile shell with FCM push, deep links, app store readiness
- 70+ PHPUnit tests, Vitest component tests, Playwright E2E

### What Worked
- Monorepo restructure early (Phase 2.1) — clean separation paid dividends through all later phases
- Tech lead review at Phase 12 caught real integration bugs (revenuecat_id never set) before they shipped
- Single-action invokable controllers kept API layer clean and testable
- RevenueCat Web Billing (presentPaywall) eliminated custom Stripe integration entirely

### What Was Inefficient
- 12 legacy phases lacked VERIFICATION.md — formal verification adopted too late (Phase 13+)
- shadcn-vue CLI failed; manual component installation was tedious but worked
- Some summary one-liners were poorly extracted (fragments, not sentences) — need better summary discipline

### Patterns Established
- Feature flag pattern: env var fallback → DB override → config endpoint → client store → UI gating
- RC period_type normalization: always strtolower() before persisting
- Axios interceptor pattern: lazy router import via dynamic import() for both 401 and 403
- Test pattern: app()->call([$job, 'handle']) for synchronous job testing without Queue::fake()

### Key Lessons
1. Set revenuecat_id (or equivalent external ID) at user creation time — webhook pipelines that look up by external ID are dead code without it
2. Run milestone audit before declaring done — Phase 17's fixes were critical
3. Adopt formal verification from Phase 1, not Phase 13

### Cost Observations
- 20 phases completed in ~4 days
- Phases 13-19 (7 phases) added retroactively from review findings — nearly half the phase count was remediation
- Template is production-ready but MOB-12 (device testing) still pending

## Cross-Milestone Trends

| Metric | v1.0 |
|--------|------|
| Phases | 20 |
| Plans | 52 |
| Tasks | 71 |
| Retroactive phases | 7 (35%) |
| PHP LOC | ~10,900 |
| TS/Vue LOC | ~7,400 |

---
*Updated: 2026-04-05*
