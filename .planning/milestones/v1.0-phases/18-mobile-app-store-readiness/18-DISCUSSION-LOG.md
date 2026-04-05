# Phase 18: Mobile App Store Readiness - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-04
**Phase:** 18-mobile-app-store-readiness
**Areas discussed:** Bottom tab navigation, Onboarding flow, ToS & legal acceptance, Support & help contact, Sentry error tracking (descoped)

---

## Bottom Tab Navigation

| Option | Description | Selected |
|--------|-------------|----------|
| Replace drawer on mobile | Bottom tabs on mobile (<md), sidebar on desktop. MobileNav removed. | ✓ |
| Bottom tabs always, no sidebar | Tabs on all sizes, remove sidebar entirely. | |
| Both coexist | Bottom tabs mobile AND sidebar desktop, drawer stays. | |

**User's choice:** Replace drawer on mobile
**Notes:** Clean separation — one nav pattern per form factor.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Same 3 as sidebar | Dashboard, Upgrade, Settings — mirrors nav.config.ts | ✓ |
| 4 tabs with dedicated Home | Includes empty slot for product-specific tab | |
| 3 tabs + More | More button opens menu for future items | |

**User's choice:** Same 3 as sidebar
**Notes:** None

---

| Option | Description | Selected |
|--------|-------------|----------|
| Keep topbar, remove hamburger | Topbar stays for branding/sign-out, hamburger removed | ✓ |
| Minimal topbar — page title only | Thin title bar, sign-out moves to settings | |
| Remove topbar entirely | No topbar on mobile | |

**User's choice:** Keep topbar, remove hamburger
**Notes:** None

---

| Option | Description | Selected |
|--------|-------------|----------|
| Authenticated screens only | Tabs inside AppLayout only | ✓ |
| All screens | Tabs everywhere including login/register | |

**User's choice:** Authenticated screens only
**Notes:** Standard mobile pattern.

---

## Onboarding Flow

| Option | Description | Selected |
|--------|-------------|----------|
| localStorage only | hasCompletedOnboarding in localStorage, device-specific | ✓ |
| User model column | onboarded_at on users table, cross-device | |
| Both | User model + localStorage cache | |

**User's choice:** localStorage only
**Notes:** No migration needed. Resets on reinstall is acceptable.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Placeholder slides with slot pattern | 3 slides with named slots for product customization | ✓ |
| Generic SaaS welcome slides | Pre-written welcome content | |
| Permission-focused slides | Slides priming for push/camera/location | |

**User's choice:** Placeholder slides with slot pattern
**Notes:** Demonstrates the pattern without prescribing content.

---

| Option | Description | Selected |
|--------|-------------|----------|
| After first login | Router guard after auth | |
| After registration only | Only new signups see it | |
| App launch (before auth) | Show before login screen on first launch | ✓ |

**User's choice:** App launch (before auth)
**Notes:** Value pitch before asking for credentials.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Login page | Onboarding → Login | |
| Register page | Onboarding → Register | |
| Choice screen | Split sign-up / log-in screen | |
| Custom | Register with prominent "I already have an account" option | ✓ |

**User's choice:** Register page with prominent "I already have an account" link to login
**Notes:** Biases toward conversion while giving returning users a clear path.

---

## ToS & Legal Acceptance

| Option | Description | Selected |
|--------|-------------|----------|
| Checkbox on register form | Required checkbox with inline ToS/Privacy links | ✓ |
| Separate acceptance screen | Dedicated screen after registration | |
| Passive agreement | Text-only, no checkbox | |

**User's choice:** Checkbox pattern, with URLs driven from API config endpoint
**Notes:** User suggested ToS/Privacy URLs should come from the API config endpoint, not hardcoded.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Static Vue routes | /terms and /privacy as Vue pages | |
| External URLs (WebView) | Links to hosted legal pages, in-app browser | ✓ |
| Backend-served markdown | API returns content, client renders | |

**User's choice:** External URLs (WebView)
**Notes:** None

---

| Option | Description | Selected |
|--------|-------------|----------|
| Version-tracked re-acceptance | Config returns tos_version, force re-accept on mismatch | |
| Accept once only | Single timestamp, no versioning | |
| You decide | Claude picks | ✓ |

**User's choice:** Claude's discretion
**Notes:** None

---

## Support & Help Contact

| Option | Description | Selected |
|--------|-------------|----------|
| In-app contact form | Form in settings, sends email | |
| Mailto link only | Opens device mail client | ✓ |
| External help center link | In-app browser to FAQ site | |

**User's choice:** Mailto link with support email from API config endpoint
**Notes:** User specified: support email should be added to the config endpoint, and since we're now adding links and support address to config, we need a management screen in the Filament superadmin panel.

---

| Option | Description | Selected |
|--------|-------------|----------|
| Pre-fill body with diagnostics | App version, platform, user ID in mailto body | ✓ |
| Plain mailto | Just opens mail to support address | |

**User's choice:** Yes — pre-fill body
**Notes:** Helps support triage without asking.

---

## Sentry Error Tracking (Descoped)

| Option | Description | Selected |
|--------|-------------|----------|
| Full integration | Install SDKs, configure with env vars | |
| Integration scaffold only | Document hooks, don't install packages | |
| Pluggable interface | Abstract behind service interface | |
| Out of scope | Remove from phase entirely | ✓ |

**User's choice:** Take out of scope
**Notes:** User explicitly descoped Sentry from Phase 18. Should be its own future phase.

---

## Claude's Discretion

- ToS version re-acceptance flow details
- Splash-to-auth routing implementation
- Skeleton component design and animation
- Offline banner position and behavior
- App settings storage approach
- Config management artisan commands

## Deferred Ideas

- Sentry error tracking (descoped from Phase 18)
- Analytics foundation (P1 gap analysis, not in Phase 18)
- Biometric auth, in-app rating, force update, etc. (P2/P3)
