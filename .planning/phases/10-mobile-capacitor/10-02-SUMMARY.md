---
phase: 10-mobile-capacitor
plan: 02
subsystem: mobile
tags: [capacitor, fcm, push-notifications, laravel, vue3, network-detection]

# Dependency graph
requires:
  - phase: 10-01
    provides: Capacitor foundation with isNative(), initCapacitor(), network plugin installed
  - phase: 08-async-ai-jobs
    provides: GenerationCompleted event and Generation model
  - phase: 09-websockets
    provides: useGeneration composable with WS polling fallback

provides:
  - FCM push notification bridge in Vue SPA (initPushNotifications)
  - Network-aware WS polling fallback via Capacitor Network plugin
  - Device token storage backend (device_tokens table, DeviceToken model)
  - POST /api/v1/devices and DELETE /api/v1/devices routes under auth:sanctum
  - GenerationCompletedPush notification with generation_id and deep_link payload
  - SendGenerationCompletedPush listener on GenerationCompleted event

affects: [future FCM channel integration, firebase credentials setup]

# Tech tracking
tech-stack:
  added:
    - "@capacitor/push-notifications": "^8.0.3"
  patterns:
    - FCM token upserted via updateOrCreate keyed on token field
    - Notification via() returns ['database'] as placeholder; FCM channel added when firebase credentials are set
    - Event listener registered via Event::listen in AppServiceProvider boot()
    - isNative() guard pattern applied to all mobile-only code paths

key-files:
  created:
    - clients/vue/src/lib/push.ts
    - backend/app/Models/DeviceToken.php
    - backend/app/Http/Controllers/Api/V1/Device/RegisterTokenController.php
    - backend/app/Http/Controllers/Api/V1/Device/UnregisterTokenController.php
    - backend/app/Notifications/GenerationCompletedPush.php
    - backend/app/Listeners/SendGenerationCompletedPush.php
    - backend/database/migrations/2026_04_03_134414_create_device_tokens_table.php
  modified:
    - clients/vue/src/lib/capacitor.ts
    - clients/vue/src/composables/useGeneration.ts
    - clients/vue/src/main.ts
    - clients/vue/package.json
    - backend/app/Models/User.php
    - backend/app/Providers/AppServiceProvider.php
    - backend/routes/api.php

key-decisions:
  - "GenerationCompletedPush notification via() returns ['database'] — stores the FCM payload shape; products add the FCM channel once firebase credentials are configured"
  - "FCM token upserted via updateOrCreate keyed on token field — prevents duplicate tokens across app reinstalls"
  - "SendGenerationCompletedPush implements ShouldQueue — push dispatch is async, does not block broadcast"
  - "Listener registered via Event::listen in AppServiceProvider boot() — consistent with existing pattern (no separate EventServiceProvider)"

patterns-established:
  - "isNative() guard pattern: all Capacitor-specific code paths check isNative() before executing"
  - "onNetworkChange() exported from capacitor.ts — single import point for network events"

requirements-completed: [MOB-08, MOB-09, MOB-10, MOB-11, SPA-14]

# Metrics
duration: 5min
completed: 2026-04-03
---

# Phase 10 Plan 02: Push Notifications and Network Detection Summary

**FCM push notification pipeline from GenerationCompleted event to device notification with deep link, plus Capacitor Network-aware WS polling fallback for mobile**

## Performance

- **Duration:** ~5 min
- **Started:** 2026-04-03T13:42:55Z
- **Completed:** 2026-04-03T13:47:17Z
- **Tasks:** 2
- **Files modified:** 14

## Accomplishments

- Created `push.ts` with `initPushNotifications` — requests permission, registers FCM token via POST /api/v1/devices, handles push tap with deep link routing to /generations/{id}
- Added `onNetworkChange()` to `capacitor.ts` and wired it into `useGeneration.ts` — connectivity loss on native triggers HTTP polling fallback immediately
- Built full backend pipeline: device_tokens table, DeviceToken model, RegisterTokenController (upsert), UnregisterTokenController, GenerationCompletedPush notification with structured FCM payload, SendGenerationCompletedPush listener on GenerationCompleted event

## Task Commits

Each task was committed atomically:

1. **Task 1: Network detection and FCM push bridge in Vue SPA** - `1bd48ef` (feat)
2. **Task 2: Backend device token storage and push notification dispatch** - `3a5dba8` (feat)

**Plan metadata:** (docs commit below)

## Files Created/Modified

- `clients/vue/src/lib/push.ts` - initPushNotifications: permission request, FCM token registration, push tap deep link handler
- `clients/vue/src/lib/capacitor.ts` - added onNetworkChange() using @capacitor/network Network plugin
- `clients/vue/src/composables/useGeneration.ts` - integrated onNetworkChange to trigger polling on connectivity loss
- `clients/vue/src/main.ts` - calls initPushNotifications(router) after app mount
- `clients/vue/package.json` - added @capacitor/push-notifications
- `backend/database/migrations/2026_04_03_134414_create_device_tokens_table.php` - device_tokens with user_id, token (unique), platform
- `backend/app/Models/DeviceToken.php` - DeviceToken model with fillable and belongsTo User
- `backend/app/Models/User.php` - added deviceTokens() hasMany relationship
- `backend/app/Http/Controllers/Api/V1/Device/RegisterTokenController.php` - POST /api/v1/devices with updateOrCreate
- `backend/app/Http/Controllers/Api/V1/Device/UnregisterTokenController.php` - DELETE /api/v1/devices
- `backend/app/Notifications/GenerationCompletedPush.php` - FCM payload with generation_id and deep_link
- `backend/app/Listeners/SendGenerationCompletedPush.php` - dispatches push on GenerationCompleted, skips if no tokens
- `backend/app/Providers/AppServiceProvider.php` - registers GenerationCompleted => SendGenerationCompletedPush listener
- `backend/routes/api.php` - POST/DELETE devices routes under auth:sanctum

## Decisions Made

- `GenerationCompletedPush` notification `via()` returns `['database']` — stores the structured FCM payload shape for the database channel. Products add the actual FCM channel (e.g., via kreait/laravel-firebase) once Firebase credentials are configured. The comment in the notification explains the integration point and references `config('services.fcm.server_key')`.
- `SendGenerationCompletedPush` implements `ShouldQueue` — push dispatch is async and does not block the broadcast event.
- Listener registered via `Event::listen` in `AppServiceProvider::boot()` — no separate EventServiceProvider created; consistent with existing observer registration pattern.
- FCM token upserted via `updateOrCreate` keyed on `['token']` — prevents duplicate rows across app reinstalls or re-registrations.

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None — no external service configuration required for the template structure. When a product configures FCM:
1. Install firebase package (e.g., `kreait/laravel-firebase`)
2. Set `FIREBASE_CREDENTIALS` in `.env` pointing to the service account JSON
3. Add the FCM channel to `GenerationCompletedPush::via()` and implement `toFcm()`

## Known Stubs

- `GenerationCompletedPush::via()` returns `['database']` only — the FCM send channel is intentionally stubbed with a comment explaining the integration point. This is by design for a template: products configure Firebase and add the FCM channel. The database channel stores the correct payload shape so the notification is structurally complete.

## Next Phase Readiness

- Push notification pipeline is structurally complete end-to-end
- Plan 10-03 can proceed with mobile build documentation and `npm run build:mobile` verification
- FCM credentials are the only remaining gap, which is a product-level concern

---
*Phase: 10-mobile-capacitor*
*Completed: 2026-04-03*
