---
phase: 13-security-hardening
plan: "03"
subsystem: security
tags: [open-redirect, security-headers, file-upload, websocket, caddy, reverb]
dependency_graph:
  requires: []
  provides: [safe-redirects, caddy-security-headers, svg-upload-blocked, reverb-origin-restriction]
  affects: [clients/vue/src/router/index.ts, clients/vue/src/pages/auth/LoginPage.vue, clients/vue/src/pages/UpgradePage.vue, docker/caddy/Caddyfile, backend/config/storage.php, backend/config/reverb.php]
tech_stack:
  added: []
  patterns: [safeRedirect helper, Caddy snippet reuse, env-driven origin restriction, MIME whitelist]
key_files:
  created:
    - backend/config/storage.php
    - backend/config/reverb.php
  modified:
    - clients/vue/src/router/index.ts
    - clients/vue/src/pages/auth/LoginPage.vue
    - clients/vue/src/pages/UpgradePage.vue
    - docker/caddy/Caddyfile
    - backend/.env.example
decisions:
  - safeRedirect exported from router/index.ts so all redirect consumers share a single validated helper
  - Caddy security_headers defined as a snippet to avoid repetition across all HTTPS site blocks
  - REVERB_ALLOWED_ORIGINS uses array_filter(explode(...)) pattern for comma-separated env var
  - SVG excluded with comment explaining XSS risk (SVG files can contain executable JavaScript)
  - security_headers NOT applied to :8080 mobile dev block (plain HTTP; HSTS inappropriate for HTTP)
metrics:
  duration_minutes: 2
  completed_date: "2026-04-04"
  tasks_completed: 2
  files_changed: 7
requirements_addressed: [SEC-04, SEC-10, SEC-11, SEC-12]
---

# Phase 13 Plan 03: Open Redirects, Security Headers, SVG Upload, Reverb Origins Summary

**One-liner:** Closed open redirect attack vectors with a validated `safeRedirect` helper, added Caddy HSTS/security headers to all HTTPS responses, removed SVG from allowed upload MIME types, and restricted Reverb WebSocket origins to env-configured SPA domains.

## Tasks Completed

| # | Task | Commit | Files |
|---|------|--------|-------|
| 1 | Fix open redirects in LoginPage, UpgradePage, and router | afe13eb | clients/vue/src/router/index.ts, LoginPage.vue, UpgradePage.vue |
| 2 | Caddy security headers, SVG removal, Reverb origin restriction | 98698fe | docker/caddy/Caddyfile, backend/config/storage.php, backend/config/reverb.php, backend/.env.example |

## What Was Built

### Task 1: Open Redirect Fix

Added a `safeRedirect(path, fallback)` helper to `router/index.ts` that validates redirect targets are relative paths (starts with `/` but not `//` — the protocol-relative URL attack vector). The helper is exported and imported in both `LoginPage.vue` and `UpgradePage.vue`, replacing the raw `|| '/dashboard'` pattern that allowed arbitrary external redirects.

### Task 2: Security Headers, SVG, Reverb

**Caddy:** Added a `(security_headers)` snippet with HSTS (2-year max-age with preload), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and `Permissions-Policy`. The snippet is imported in all 4 HTTPS site blocks (`api`, `vue`, `react`, `ws`). The `:8080` mobile dev block intentionally excluded.

**Storage:** Removed `image/svg+xml` from the `allowed_mimes` whitelist in `backend/config/storage.php`. SVG files can contain executable JavaScript and pose XSS risk when served from user-controlled paths.

**Reverb:** Changed `'allowed_origins' => ['*']` to `'allowed_origins' => array_filter(explode(',', env('REVERB_ALLOWED_ORIGINS', '')))`. Added `REVERB_ALLOWED_ORIGINS="https://vue.saas.test,https://react.saas.test"` to `backend/.env.example` near the REVERB env vars section.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Caddyfile in worktree used hardcoded saas.test hostnames**
- **Found during:** Task 2
- **Issue:** The worktree's Caddyfile had hardcoded `https://api.saas.test` instead of `https://api.{$APP_DOMAIN}` and was missing the `ws.saas.test` block and the `:8080` mobile dev block
- **Fix:** Rewrote Caddyfile to match the main repo's parameterized template format, adding security headers snippet
- **Files modified:** docker/caddy/Caddyfile
- **Commit:** 98698fe

**2. [Rule 2 - Missing file] storage.php and reverb.php did not exist in worktree**
- **Found during:** Task 2
- **Issue:** The worktree's `backend/config/` directory did not contain `storage.php` or `reverb.php` — these existed only in the main repo
- **Fix:** Created both files in the worktree, incorporating the security fixes (SVG removal, env-driven origins)
- **Files modified:** backend/config/storage.php (created), backend/config/reverb.php (created)
- **Commit:** 98698fe

## Verification

```
grep -c "import security_headers" docker/caddy/Caddyfile  → 4
grep "svg" backend/config/storage.php                      → (empty — correct)
grep "allowed_origins" backend/config/reverb.php           → env-driven value
grep "safeRedirect" clients/vue/src/router/index.ts        → function definition + export
grep "safeRedirect" clients/vue/src/pages/auth/LoginPage.vue → usage
grep "safeRedirect" clients/vue/src/pages/UpgradePage.vue  → usage
```

## Known Stubs

None — all changes are complete security fixes with no placeholder values.

## Self-Check: PASSED

Files created/modified:
- clients/vue/src/router/index.ts — FOUND
- clients/vue/src/pages/auth/LoginPage.vue — FOUND
- clients/vue/src/pages/UpgradePage.vue — FOUND
- docker/caddy/Caddyfile — FOUND
- backend/config/storage.php — FOUND
- backend/config/reverb.php — FOUND
- backend/.env.example — FOUND

Commits:
- afe13eb — FOUND
- 98698fe — FOUND
