---
phase: 16-polish-and-template-readiness
plan: "03"
subsystem: infra
tags: [docker, mkcert, capacitor, linux, macos, env]

requires:
  - phase: 12-hardening-dx
    provides: setup.sh and .env.example baseline

provides:
  - Cross-platform setup.sh (macOS + Linux mkcert install)
  - Capacitor appId/appName/scheme documented as per-product customization points
  - clients/vue/.env.example with VITE_APP_NAME and key vars documented
  - backend/.env.example SANCTUM_TOKEN_EXPIRATION documented

affects: [onboarding, developer-experience, mobile-setup]

tech-stack:
  added: []
  patterns:
    - "Platform detection via $OSTYPE in bash scripts (darwin vs linux-gnu)"
    - "Linux mkcert install: apt-get libnss3-tools + GitHub releases binary"

key-files:
  created:
    - clients/vue/.env.example
  modified:
    - docker/scripts/setup.sh
    - clients/vue/capacitor.config.ts
    - backend/.env.example

key-decisions:
  - "Linux mkcert install uses apt-get for libnss3-tools then downloads binary from GitHub releases"
  - "macOS-only security add-trusted-cert call guarded with OSTYPE darwin check"
  - "SANCTUM_TOKEN_EXPIRATION=10080 (7 days) documented in backend/.env.example"

patterns-established:
  - "Platform guards: [[ $OSTYPE == darwin* ]] for macOS-specific commands in setup.sh"

requirements-completed:
  - POL-02
  - POL-03
  - POL-07
  - POL-15

duration: 10min
completed: 2026-04-04
---

# Phase 16 Plan 03: Infrastructure and Config Polish Summary

**Cross-platform setup.sh with Linux mkcert install path, Capacitor appId/appName/scheme CHANGE THIS markers, and vue .env.example created**

## Performance

- **Duration:** 10 min
- **Started:** 2026-04-04T00:00:00Z
- **Completed:** 2026-04-04T00:10:00Z
- **Tasks:** 1
- **Files modified:** 4

## Accomplishments

- setup.sh now installs mkcert on Linux via apt-get + GitHub releases binary (not just brew)
- macOS-only `security add-trusted-cert` call guarded with `$OSTYPE == "darwin"*` check
- `capacitor.config.ts` has three CHANGE THIS comments documenting appId, appName, and androidScheme as per-product customization points
- `clients/vue/.env.example` created with VITE_APP_NAME, VITE_API_URL, Reverb vars, and CAPACITOR_SERVER_URL stub
- `backend/.env.example` now documents SANCTUM_TOKEN_EXPIRATION=10080 (7 days)

## Task Commits

1. **Task 1: Cross-platform setup.sh and Capacitor customization docs** - `f88834d` (feat)

**Plan metadata:** (docs commit — see below)

## Files Created/Modified

- `docker/scripts/setup.sh` - Added Linux mkcert install via apt-get + GitHub releases; guarded macOS-only keychain command
- `clients/vue/capacitor.config.ts` - Added three CHANGE THIS comments for appId, appName, androidScheme
- `clients/vue/.env.example` - Created with VITE_APP_NAME and all key env vars documented
- `backend/.env.example` - Added SANCTUM_TOKEN_EXPIRATION=10080 with description comment

## Decisions Made

- Linux mkcert install: apt-get for libnss3-tools (NSS cert store) + direct binary from GitHub releases — matches mkcert's own Linux install guide
- SANCTUM_TOKEN_EXPIRATION default of 10080 minutes (7 days) — reasonable session length for B2C SaaS

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 2 - Missing Critical] Added SANCTUM_TOKEN_EXPIRATION to backend/.env.example**
- **Found during:** Task 1
- **Issue:** Plan said "just confirm it's there" but it was absent from backend/.env.example
- **Fix:** Added `SANCTUM_TOKEN_EXPIRATION=10080` with a description comment above it
- **Files modified:** backend/.env.example
- **Verification:** grep confirms presence
- **Committed in:** f88834d

---

**Total deviations:** 1 auto-fixed (Rule 2 - missing critical documentation)
**Impact on plan:** Minor addition, no scope creep. Token expiration was a Phase 13 security requirement.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- All LOW findings from the polish phase addressed or documented
- setup.sh is now usable by Linux developers cloning the template
- Capacitor customization points are clearly marked for product developers
- Phase 16 plan 03 complete — phase 16 fully done

---
*Phase: 16-polish-and-template-readiness*
*Completed: 2026-04-04*
