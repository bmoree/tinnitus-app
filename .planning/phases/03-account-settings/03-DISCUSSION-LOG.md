# Phase 3: Account Settings - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-02
**Phase:** 03-account-settings
**Areas discussed:** Settings page layout, Email change verification, Account deletion guard, Billing portal link handling

---

## Settings Page Layout

| Option | Description | Selected |
|--------|-------------|----------|
| Single scrollable page with sections | Profile / Password / Danger Zone as Cards. Simple and linear. | ✓ |
| Tabbed layout | Tabs at top, one section per tab. Better for larger settings pages. | |

**User's choice:** Single scrollable page with sections
**Notes:** Three Card sections stacked vertically. Appropriate for 3 sections.

---

## Email Change Verification

| Option | Description | Selected |
|--------|-------------|----------|
| Immediate update, no re-verification | Email changes instantly. Simpler flow. | |
| Re-verification required before new email takes effect | Verification email sent to new address. Old email stays active until confirmed. | ✓ |

**User's choice:** Re-verification required
**Notes:** Requires `pending_email` column on users table.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Show pending email with 'Resend verification' link | Settings page shows pending state inline. | ✓ |
| Show a banner/toast and clear the form | Success message shown, no persistent pending state in UI. | |

**User's choice:** Show pending email with Resend verification link
**Notes:** Inline under email field: `→ pending: new@email.com [Resend]`.

---

## Account Deletion Guard

| Option | Description | Selected |
|--------|-------------|----------|
| Password confirmation in a modal | User enters current password in modal to confirm deletion. | ✓ |
| Type-to-confirm in a modal | User types email or 'DELETE'. | |
| Simple modal confirm | 'Are you sure?' + red button. No extra friction. | |

**User's choice:** Password confirmation in modal
**Notes:** User flagged that password manager autofill defeats the purpose. Mitigation: `autocomplete="off"` on the deletion input + dynamic rendering (v-if so input not in DOM until modal opens).

---

| Option | Description | Selected |
|--------|-------------|----------|
| Hard delete + cascade (Recommended) | User deleted, tokens cascade, file cleanup via Phase 7 observer. | ✓ |
| Soft delete | Mark as deleted, retain data. Contradicts AUTH-10 'permanently delete'. | |

**User's choice:** Hard delete with cascade

---

## Billing Portal Link Handling

| Option | Description | Selected |
|--------|-------------|----------|
| Render disabled/hidden placeholder | Billing section included now, button disabled. Phase 5 wires real URL. | ✓ |
| Skip entirely — Phase 5 adds the section | Phase 5 adds billing UI to this page. | |

**User's choice:** Disabled placeholder section
**Notes:** Phase 5 activates the "Manage Billing" button and wires the real RevenueCat/Stripe portal URL.

---

## Claude's Discretion

- Route name and path for settings page
- Success feedback after saving (toast vs inline success state)
- Post-deletion redirect target (login page)
- pending_email verification token storage approach

## Deferred Ideas

None — discussion stayed within phase scope.
