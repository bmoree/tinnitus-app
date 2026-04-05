# Phase 11: Test Infrastructure - Context

**Gathered:** 2026-04-03
**Status:** Ready for planning
**Mode:** Auto-generated (infrastructure phase)

<domain>
## Phase Boundary

PHPUnit feature and unit suites, factories with lifecycle states, RevenueCatFake and StorageFake, Vitest, and Playwright are all configured and passing.

</domain>

<decisions>
## Implementation Decisions

### Claude's Discretion
All implementation choices are at Claude's discretion — pure infrastructure phase. Use ROADMAP phase goal, success criteria, and codebase conventions to guide decisions.

Key requirements:
- PHPUnit already partially configured (Laravel default) — extend with feature/unit suite separation
- UserFactory needs states: subscribed, on_trial, expired, banned, superadmin
- GenerationFactory needs states: pending, processing, completed, failed
- RevenueCatFake: mock webhook signature verification and subscription sync
- StorageFake: mock DO Spaces upload/signed URL without real S3 calls
- Vitest for Vue component tests in clients/vue/
- Playwright for E2E tests (Chromium + Firefox, headed + headless)

</decisions>

<code_context>
## Existing Code Insights

Existing factories: UserFactory, FileFactory, GenerationFactory (basic versions from prior phases).
PHPUnit is the testing framework (per CLAUDE.md — no Pest).
Vue SPA at clients/vue/ with Vite.

</code_context>

<specifics>
## Specific Ideas

No specific requirements — infrastructure phase.

</specifics>

<deferred>
## Deferred Ideas

None.

</deferred>
