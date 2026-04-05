# Phase 10: Mobile (Capacitor) - Context

**Gathered:** 2026-04-03
**Status:** Ready for planning

<domain>
## Phase Boundary

The Vue SPA runs as a native iOS and Android app via Capacitor with native bridges, FCM push notifications, and the full starter feature set verified on both platforms.

</domain>

<decisions>
## Implementation Decisions

### Capacitor Setup & Native Bridges
- Capacitor initialized inside `clients/vue/` — same Vite build, Capacitor wraps the dist output
- Safe areas via CSS `env(safe-area-inset-*)` + Capacitor StatusBar plugin — pure CSS, no layout JS
- Android back button via Capacitor App plugin `backButton` listener — navigate Vue Router back, exit on last route
- `npm run build:mobile` script: Vite build then `npx cap sync`

### Push Notifications & Deep Links
- Firebase Cloud Messaging (FCM) for both iOS and Android — single SDK via Capacitor Push Notifications plugin
- FCM token registered on app launch, stored via `POST /api/v1/devices` endpoint
- Deep links via `saas://generations/{id}` custom URL scheme
- Backend push sending via Laravel Notification channel with FCM driver

### Claude's Discretion
- Capacitor config (capacitor.config.ts) settings
- Platform-specific build configs (Info.plist, AndroidManifest.xml)
- Network status detection for WS fallback
- Device verification endpoint design

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- Vue SPA build in `clients/vue/` — Vite-based, already produces dist/
- useGeneration composable with WS polling fallback from Phase 9
- Auth store with token management
- Subscription store with RevenueCat
- Axios client with auth interceptor

### Established Patterns
- Vue Router with auth guards
- Pinia stores for state management
- shadcn-vue UI components
- Vite env vars with VITE_ prefix

### Integration Points
- `clients/vue/capacitor.config.ts` — new file
- `clients/vue/package.json` — add Capacitor dependencies and build:mobile script
- `backend/routes/api.php` — add devices endpoint
- `backend/database/migrations/` — devices table for FCM tokens
- Native project dirs: `clients/vue/ios/` and `clients/vue/android/`

</code_context>

<specifics>
## Specific Ideas

No specific requirements — open to standard Capacitor approaches.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>
