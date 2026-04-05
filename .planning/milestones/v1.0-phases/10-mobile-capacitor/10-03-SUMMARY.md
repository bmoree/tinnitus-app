---
phase: 10-mobile-capacitor
plan: 03
status: complete
started: 2026-04-03
completed: 2026-04-03
duration_minutes: 45
---

# Plan 10-03 Summary: Mobile Verification

## What Was Done
- Verified Android emulator loads the Vue SPA via Capacitor
- Fixed VITE_API_URL for Capacitor builds (API calls were going to localhost)
- Fixed Firebase crash (lazy push init, graceful fallback when google-services.json missing)
- Moved push notification init from auth side effect to capacitor.ts platform concern
- Created Caddy HTTP :8080 mobile dev endpoint (avoids self-signed cert issues in WebView)
- Added network_security_config.xml for Android cleartext/dev trust
- Added `make android` and `make ios` Makefile targets
- Verified login works end-to-end on Android emulator

## Deviations
- [Rule 3] Mobile dev uses HTTP :8080 instead of HTTPS :8443 — Android WebView rejects self-signed mkcert certs
- [Rule 1] Push init moved from main.ts to capacitor.ts — user feedback that push registration is a platform concern, not an auth side effect
- iOS testing deferred — user doesn't have Xcode installed

## Key Files

### Created
- clients/vue/android/app/src/main/res/xml/network_security_config.xml

### Modified
- docker/caddy/Caddyfile — added :8080 mobile dev endpoint
- compose.yaml — exposed port 8080
- Makefile — added android/ios targets, tolerant devd
- clients/vue/capacitor.config.ts — env-driven server URL
- clients/vue/src/lib/push.ts — graceful Firebase unavailability
- clients/vue/src/lib/capacitor.ts — lazy push init after auth check
- clients/vue/src/main.ts — removed eager push init
- clients/vue/package.json — VITE_API_URL in build:mobile
- backend/.env.example — mobile CORS origins
- backend/config/cors.php — broadcasting path added

## Self-Check: PASSED
- Android emulator loads app at http://10.0.2.2:8080 ✓
- Login works end-to-end ✓
- App doesn't crash without Firebase ✓
- make android workflow works ✓
