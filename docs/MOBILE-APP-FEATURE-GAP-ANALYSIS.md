# Mobile App Feature Gap Analysis

**Date:** 2026-04-04
**Perspective:** Lead Product Designer
**Scope:** Features vital to any B2C mobile app that are missing from the starter template

---

## Executive Summary

This template has a solid backend foundation (auth, subscriptions, file storage, real-time) and basic mobile scaffolding (Capacitor, push notifications, network monitoring). However, it lacks several features that users expect from any modern mobile app — and that Apple/Google require for store approval. The gaps fall into six categories: **first-run experience**, **platform compliance**, **native feel**, **trust & safety**, **observability**, and **engagement loops**.

---

## 1. First-Run Experience

### 1.1 Onboarding Flow (Critical)

**Status:** Missing entirely
**Impact:** High — first session determines retention

After registration and email verification, the user lands on a bare "Welcome. Your dashboard is ready." card. There is no guided introduction, no value demonstration, and no progressive profile setup.

**What a starter template needs:**
- A swipeable 3-5 screen walkthrough (value props, key features, permissions)
- Permission priming screens before requesting push notifications / camera / location (explain *why* before the OS prompt fires)
- Optional profile completion step (avatar, preferences)
- "Skip" affordance on every step — never trap users
- `hasCompletedOnboarding` flag on user model or localStorage, checked by router guard
- Re-enterable from settings ("View app tour")

**Why this belongs in a template:** Every clone will need onboarding. Building the skeleton once (route guard, step controller, slide component, persistence) saves every downstream product from reinventing it.

### 1.2 Splash Screen to Content Transition

**Status:** Partially exists (native splash configured, auto-hide enabled)
**Gap:** No animated transition or auth-state routing from splash

The Capacitor splash screen shows and auto-hides, but there's no logic bridging the splash → auth check → correct landing screen. Users see a flash of the login page even when authenticated.

**What's needed:**
- Hold splash until auth hydration completes
- Route directly to dashboard (authenticated) or onboarding/login (guest)
- Optional branded loading animation during the bridge

---

## 2. App Store / Play Store Compliance

### 2.1 Terms of Service & Privacy Policy Acceptance (Critical)

**Status:** Missing
**Impact:** App Store rejection risk

Apple requires that users accept ToS/Privacy Policy before using the app. There is no acceptance checkbox on registration, no `accepted_tos_at` timestamp, and no legal document screens.

**What's needed:**
- Checkbox + links on registration form ("I agree to the [Terms] and [Privacy Policy]")
- `accepted_tos_at` column on users table
- Static legal page routes (can be WebView or in-app markdown)
- Re-acceptance flow when terms are updated (version tracking)

### 2.2 Apple Sign-In (Critical for iOS)

**Status:** Missing
**Impact:** Apple requires apps with *any* third-party login to also offer Sign in with Apple

Currently only email/password auth exists. If any social auth is ever added, Apple Sign-In becomes mandatory.

**What's needed:**
- Sign in with Apple (iOS native + web fallback)
- Google Sign-In (expected by users on both platforms)
- Backend OAuth flow with account linking (email collision handling)
- Social account disconnect from settings

### 2.3 Restore Purchases Button (Required)

**Status:** Missing
**Impact:** App Store rejection risk — Apple requires a visible "Restore Purchases" option

RevenueCat handles restoration automatically on login, but Apple requires an *explicit* user-visible button.

**What's needed:**
- "Restore Purchases" button on the Upgrade page and/or Settings > Billing
- Calls RevenueCat's `restorePurchases()` method
- Success/failure toast feedback

### 2.4 Account Deletion Compliance

**Status:** Exists (hard delete with password confirmation)
**Gap:** No soft-delete grace period, no GDPR data export

Apple and GDPR require account deletion. The template has this, but:
- Hard delete is immediate with no recovery window — risky for accidental deletions
- No "Download my data" export (GDPR Article 20 requirement in EU)
- No scheduled deletion (e.g., "Your account will be deleted in 30 days")

**What's needed:**
- Soft delete with 30-day grace period before permanent removal
- Data export endpoint (JSON/ZIP of user's data)
- Cancellation email with reactivation link

---

## 3. Native Mobile Feel

### 3.1 Bottom Tab Navigation (High Priority)

**Status:** Missing — uses hamburger drawer + sidebar
**Impact:** High — bottom tabs are the dominant mobile navigation pattern

The current navigation (collapsible sidebar on desktop, hamburger sheet on mobile) works for web but feels foreign on mobile. Every major mobile app uses bottom tabs for primary navigation.

**What's needed:**
- Bottom tab bar component (3-5 tabs) visible on all authenticated screens
- Tab items: Home, [product-specific], Upgrade, Settings
- Active tab indicator with icon + label
- Badge support (e.g., notification count)
- Hidden on auth/onboarding screens
- Coexists with sidebar on tablet/desktop (responsive layout switch)

### 3.2 Keyboard Handling (High Priority)

**Status:** Missing
**Impact:** High — broken keyboard behavior is the #1 complaint on hybrid apps

No `@capacitor/keyboard` plugin installed. On iOS, the keyboard covers input fields. On Android, the viewport resizes unpredictably.

**What's needed:**
- `@capacitor/keyboard` plugin
- Keyboard-aware scroll views on forms (login, register, settings)
- `keyboardWillShow`/`keyboardWillHide` listeners to adjust layout
- `accessoryBarVisible` control for iOS toolbar
- Input focus scroll-into-view behavior

### 3.3 Haptic Feedback (Medium Priority)

**Status:** Missing
**Impact:** Medium — subtle but expected on premium apps

No haptic feedback on any interaction. Modern mobile apps use haptics on:
- Button presses (light impact)
- Toggle switches (medium impact)
- Destructive actions (heavy impact/warning)
- Pull-to-refresh trigger
- Success confirmations

**What's needed:**
- `@capacitor/haptics` plugin
- `useHaptics()` composable wrapping impact/notification/selection styles
- Applied to key interactions (delete confirmation, purchase success, toggle)

### 3.4 Pull-to-Refresh (Medium Priority)

**Status:** Missing
**Impact:** Medium — universal mobile gesture expectation

Users instinctively pull down to refresh content. The template has no pull-to-refresh on any screen.

**What's needed:**
- Pull-to-refresh composable/component
- Applied to dashboard and any list views
- Works with Capacitor's native pull-to-refresh or custom implementation
- Integrates with data fetching (re-fetch user, subscription, content)

### 3.5 Biometric Authentication (Medium Priority)

**Status:** Missing
**Impact:** Medium — expected for apps handling payments/sensitive data

No Face ID / Touch ID / fingerprint support. Users with subscriptions expect biometric lock.

**What's needed:**
- `@aparajita/capacitor-biometric-auth` or similar plugin
- Biometric unlock option in settings (opt-in)
- Biometric prompt on app resume (if enabled)
- Fallback to password/PIN
- Secure token storage in Keychain/Keystore (not localStorage)

### 3.6 Skeleton Loading Screens (Medium Priority)

**Status:** Only spinner on buttons — no content skeletons
**Impact:** Medium — perceived performance

The template shows nothing while data loads. Skeleton screens reduce perceived load time.

**What's needed:**
- Skeleton component (shimmer rectangles matching content layout)
- Applied to dashboard, settings, upgrade page during data fetch
- Consistent pattern for any list/card/profile loading state

### 3.7 Offline Banner & Graceful Degradation (Medium Priority)

**Status:** Network monitoring exists but no UI indicator
**Impact:** Medium — users need to know when they're offline

The Capacitor network listener detects connectivity changes and triggers polling fallback, but there's no visual indicator. Users don't know why things aren't updating.

**What's needed:**
- Persistent banner/bar at top of screen when offline ("No internet connection")
- Auto-dismiss when connectivity returns
- Queue failed actions for retry (optimistic UI pattern)
- Disable destructive actions while offline

---

## 4. Trust & Safety

### 4.1 In-App Support / Contact (High Priority)

**Status:** Missing
**Impact:** High — users with billing issues need a way to reach you

No contact form, help center, FAQ, or chat widget. A user who can't restore purchases or has a billing issue has no recourse inside the app.

**What's needed:**
- "Help & Support" section in settings
- Contact form (name, email, message, optional screenshot) → email or ticket system
- FAQ/help articles (can be static markdown or WebView to docs site)
- Link to email support as minimum viable option
- Optional: in-app chat (Intercom, Crisp, etc.)

### 4.2 Multi-Factor Authentication (Medium Priority)

**Status:** Missing
**Impact:** Medium — expected for apps handling payments

No TOTP, SMS, or any second factor. Users managing subscriptions expect MFA.

**What's needed:**
- TOTP-based 2FA (Google Authenticator compatible)
- Setup flow with QR code + backup codes
- MFA challenge on login when enabled
- Recovery flow for lost authenticator
- Toggle in settings

### 4.3 Session Management (Low-Medium Priority)

**Status:** Partial — logout revokes current token only
**Impact:** Low-Medium

Users can't see or revoke other active sessions. If a device is lost, they can only change their password.

**What's needed:**
- "Active Sessions" list in settings (device, platform, last active, location)
- "Sign out other devices" button
- "Sign out everywhere" option
- Push notification on new device login

---

## 5. Observability & Quality

### 5.1 Error Tracking (Critical for Production)

**Status:** Missing
**Impact:** Critical — you can't fix what you can't see

No Sentry, Bugsnag, or any error tracking. Crashes and errors in production are invisible.

**What's needed:**
- Sentry (or equivalent) integration for both:
  - Backend (Laravel): unhandled exceptions, failed jobs, slow queries
  - Frontend (Vue): JS errors, unhandled rejections, component errors
- Source maps uploaded on deploy
- User context attached to error reports
- Release tracking

### 5.2 Analytics Foundation (High Priority)

**Status:** Missing
**Impact:** High — can't measure retention, conversion, or churn without it

No analytics of any kind. A B2C app without analytics is flying blind.

**What's needed:**
- Analytics provider integration (Mixpanel, Amplitude, PostHog, or Segment)
- Core events tracked automatically:
  - `app_opened`, `session_start`
  - `signup_completed`, `login_completed`
  - `onboarding_started`, `onboarding_completed`, `onboarding_skipped`
  - `paywall_viewed`, `purchase_started`, `purchase_completed`
  - `subscription_cancelled`
  - `feature_used:{name}`
- User properties: subscription tier, platform, app version
- Screen view tracking (auto or manual)
- Consent-aware (disabled until user opts in, if required by region)

### 5.3 App Version Checking / Force Update (Medium Priority)

**Status:** Missing
**Impact:** Medium — critical for breaking API changes

No mechanism to tell users they're running an outdated version that's no longer compatible.

**What's needed:**
- Backend endpoint returning `{ minVersion, latestVersion, updateUrl }`
- Client check on app launch and resume
- Soft prompt for optional updates ("New version available")
- Hard block for required updates ("Please update to continue")
- Deep link to App Store / Play Store listing

---

## 6. Engagement & Retention Loops

### 6.1 In-App Rating Prompt (Medium Priority)

**Status:** Missing
**Impact:** Medium — ratings drive organic discovery

No app review/rating prompt. Apple and Google provide native APIs for this.

**What's needed:**
- `@capacitor-community/app-review` or native API call
- Triggered after positive moments (e.g., completing a generation, 3rd session)
- Respect "Don't ask again" — track in user preferences
- Never show during negative experiences (errors, billing issues)

### 6.2 Deep Linking / Universal Links (Low-Medium Priority)

**Status:** Partial — push notification deep links work, but no universal/app links configured
**Impact:** Low-Medium for template, high for products that share content

AppDelegate has URL handler stubs but no Associated Domains (iOS) or intent-filter (Android) configured.

**What's needed:**
- iOS Associated Domains configuration (`.well-known/apple-app-site-association`)
- Android App Links intent-filter in AndroidManifest.xml
- `/.well-known/assetlinks.json` on the API domain
- Route parser on the Vue side to handle incoming URLs
- Documentation for configuring per-product

### 6.3 Local Notifications / Reminders (Low Priority)

**Status:** Missing
**Impact:** Low for template — product-specific

No local notification scheduling. Useful for reminders, streaks, or time-based features.

**What's needed:**
- `@capacitor/local-notifications` plugin
- Scheduling API composable
- Permission handling
- Notification tap routing

---

## 7. Developer Experience Gaps

These aren't user-facing but affect every product built on this template:

| Gap | Impact | Notes |
|-----|--------|-------|
| No image processing (resize, compress, thumbnail) | Medium | Every app with user-generated images needs this |
| No audit logging | Low | Useful for compliance and debugging |
| No feature flag infrastructure | Medium | Can't do gradual rollouts safely |
| No i18n active usage | Low | Config exists but no translation files or middleware |
| No dark mode toggle UI | Low | CSS variables exist, no user-facing switch |
| No pagination/infinite scroll pattern | Medium | First product with a list view will need this |
| No empty state components | Low | Every data screen needs a "nothing here yet" state |
| No maintenance mode page | Low | Needed for production deploys |

---

## Priority Matrix

### P0 — Must Have Before First Store Submission
| Feature | Section | Effort |
|---------|---------|--------|
| Terms of Service / Privacy Policy acceptance | 2.1 | S |
| Apple Sign-In (required if any social auth exists) | 2.2 | M |
| Restore Purchases button | 2.3 | XS |
| Error tracking (Sentry) | 5.1 | S |
| Keyboard handling | 3.2 | S |

### P1 — Expected by Users on Day 1
| Feature | Section | Effort |
|---------|---------|--------|
| Onboarding flow | 1.1 | M |
| Bottom tab navigation | 3.1 | M |
| In-app support / contact | 4.1 | S |
| Analytics foundation | 5.2 | M |
| Offline banner | 3.7 | S |
| Skeleton loading screens | 3.6 | S |
| Splash → auth routing | 1.2 | S |

### P2 — Important for Growth & Retention
| Feature | Section | Effort |
|---------|---------|--------|
| Biometric authentication | 3.5 | M |
| In-app rating prompt | 6.1 | XS |
| App version / force update | 5.3 | S |
| Pull-to-refresh | 3.4 | S |
| Deep linking / universal links | 6.2 | M |
| GDPR data export | 2.4 | S |
| Soft-delete grace period | 2.4 | S |

### P3 — Nice to Have / Product-Specific
| Feature | Section | Effort |
|---------|---------|--------|
| Haptic feedback | 3.3 | S |
| Multi-factor authentication | 4.2 | L |
| Session management UI | 4.3 | M |
| Local notifications | 6.3 | S |
| Dark mode toggle UI | 7 | XS |
| Feature flags | 7 | M |

**Effort key:** XS = hours, S = 1-2 days, M = 3-5 days, L = 1-2 weeks

---

## Recommended Implementation Order

**Phase A — Store Readiness** (P0 items)
Get the app submittable. Legal acceptance, restore purchases, keyboard fixes, error tracking.

**Phase B — First Impression** (P1 items)
Make the first session feel like a native app. Onboarding, bottom tabs, skeleton screens, analytics.

**Phase C — Retention Mechanics** (P2 items)
Keep users coming back. Biometrics, rating prompts, force update, deep links.

**Phase D — Polish** (P3 items)
Differentiate on quality. Haptics, MFA, session management, feature flags.

---

*This analysis was generated from a full codebase audit of the saas-template-b2c repository at commit `f32ada6` (2026-04-04).*
