# Phase 3: Account Settings - Context

**Gathered:** 2026-04-02
**Status:** Ready for planning

<domain>
## Phase Boundary

A logged-in user can update their profile (name, email with re-verification flow), change their password, and permanently delete their account — all from a single scrollable settings page within the AppLayout built in Phase 2. A disabled billing portal placeholder section is included for Phase 5 to wire up.

Subscription UI, billing portal activation, account recovery, and admin-level account management are out of scope for this phase.

</domain>

<decisions>
## Implementation Decisions

### Settings Page Layout

- **D-01:** **Single scrollable page** with three Card sections stacked vertically: Profile (name + email), Password (change password), Danger Zone (delete account). No tabs. Simple and linear — appropriate for 3 sections. Route: `/settings` or `/account`.

### Email Change Verification

- **D-02:** Changing email **requires re-verification** of the new address before it takes effect. The old email remains active until the new one is verified. This requires a `pending_email` column on the `users` table (added this phase).
- **D-03:** While a new email is pending, the settings page shows: current email + `→ pending: new@email.com [Resend verification]` link. The Resend link re-sends the verification email to the pending address.
- **D-04:** After the new email is verified, `email` is updated to the new value, `pending_email` is cleared, and the Pinia `useAuthStore` `user` object is refreshed via `fetchUser`.

### Account Deletion

- **D-05:** Deletion requires **password confirmation in a modal**. Danger Zone section has a "Delete account" button → modal opens → user enters current password → clicks confirm. Server verifies password before proceeding.
- **D-06:** The password confirmation input inside the deletion modal must use `autocomplete="off"` to prevent password manager prefill. Additionally, the input is dynamically rendered (Vue only mounts it when the modal opens) — this prevents password managers from pre-filling on page load. Do NOT use `autocomplete="current-password"` on this input.
- **D-07:** **Hard delete**: user row deleted → Sanctum personal_access_tokens cascade-deleted via DB foreign key → current token revoked → redirect to login. File cleanup is handled by UserObserver (wired in Phase 7 — no file cleanup needed in Phase 3).

### Billing Portal Placeholder

- **D-08:** Include a **disabled "Billing & Subscription" section** at the bottom of the settings page. The section renders a Card with a "Manage Billing" button that is disabled (or not rendered) for users without an active subscription. Phase 5 wires the real RevenueCat/Stripe billing portal URL. No backend call in Phase 3.

### Claude's Discretion

- Route name and path for the settings page (e.g., `/settings`, named `account.settings`)
- Whether profile (name+email) and password are in separate Cards or one Card with sections
- Success feedback after saving profile / changing password (toast notification or inline success state)
- Post-deletion redirect target (login page)
- `pending_email` verification token storage (reuse Laravel's standard email verification mechanism or a custom token column)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Requirements

- `.planning/REQUIREMENTS.md` — AUTH-08, AUTH-09, AUTH-10 (account settings requirements), SPA-08 (account settings page spec)

### Prior Phase Context

- `.planning/phases/01-laravel-foundation/01-CONTEXT.md` — D-04 (localStorage token, Bearer injection), D-03 (PostgreSQL)
- `.planning/phases/02-vue-spa-shell/02-CONTEXT.md` — D-01 (shadcn-vue components), D-03/D-04 (Pinia useAuthStore surface), D-08/D-09 (form UX: server errors inline, submit disables button + inputs), D-06 (nav.config.ts pattern)

### Product Specs

- `docs/PDR.md` — §4.1 Authentication feature table
- `docs/implementation-plan.md` — Phase 3 section

### Project Context

- `.planning/PROJECT.md` — Constraints section

No external ADRs referenced.

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets

- shadcn-vue components (Button, Input, Card, Toast, Modal/Dialog, Badge) — built in Phase 2, used directly here
- `useAuthStore` (Pinia) — `user`, `fetchUser` action used to refresh state after profile update or email change
- AppLayout + nav shell — settings page lives inside this layout
- Axios client with Bearer interceptor — used for all API calls on this page

### Established Patterns

- Server errors inline under each field (Phase 2 D-08) — applies to all forms on this page
- Submit: button spinner + inputs disabled (Phase 2 D-09) — applies to all forms on this page
- Token in localStorage (Phase 1 D-04) — no change needed for account settings

### Integration Points

- `PATCH /api/v1/user/profile` — update name + initiate email change (new Phase 3 endpoint)
- `PATCH /api/v1/user/password` — change password (new Phase 3 endpoint)
- `POST /api/v1/user/email/resend-verification` — resend pending email verification (new Phase 3 endpoint)
- `DELETE /api/v1/user` — delete account with password confirmation (new Phase 3 endpoint)
- `useAuthStore.fetchUser()` — called after successful profile update to sync store
- Phase 7 (File Storage) wires `UserObserver` for file cleanup on deletion — Phase 3 only deletes the user row
- Phase 5 (Subscriptions Frontend) activates the billing portal section built as a placeholder here

</code_context>

<specifics>
## Specific Ideas

- Pending email UX: inline under the email field — `→ pending: new@email.com` with a small "Resend" button and an "×" to cancel the pending change.
- Deletion modal: dynamically rendered (`:key="modalOpen"` or `v-if` on the modal body) so the password input is not in the DOM until the user clicks "Delete account". This prevents password manager prefill without relying solely on `autocomplete="off"`.
- Danger Zone section styled with a subtle red border or red heading to visually separate it from the rest of the page.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>

---

*Phase: 03-account-settings*
*Context gathered: 2026-04-02*
