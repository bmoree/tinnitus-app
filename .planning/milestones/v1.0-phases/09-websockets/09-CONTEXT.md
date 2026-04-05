# Phase 9: WebSockets - Context

**Gathered:** 2026-04-03
**Status:** Ready for planning

<domain>
## Phase Boundary

Reverb is running as a Forge daemon with private and presence channels, and Vue composables deliver real-time generation updates to the UI with a polling fallback. Toast notifications fire on GenerationCompleted.

</domain>

<decisions>
## Implementation Decisions

### Reverb & Channel Architecture
- Reverb container in compose.yaml with Caddy WebSocket proxy at `wss://ws.saas.test`
- Single `private-user.{id}` channel for all per-user events — one subscription per user
- Laravel's built-in `/broadcasting/auth` endpoint via Sanctum — no custom auth
- Forge daemon config documented in README: `php artisan reverb:start --host=0.0.0.0 --port=8080`

### Vue Composables & UX
- Laravel Echo + Pusher.js (Reverb is Pusher-compatible) — official Laravel approach
- Generic `useChannel(channelName)` composable returning `{ subscribe, listen, leave }` — reusable across features
- Polling fallback: single HTTP poll to GET /api/v1/generations/{id} when WS disconnects, reconnect every 5s
- Toast notifications via existing shadcn-vue `useToast` on GenerationCompleted event

### Claude's Discretion
- Echo configuration details and Vite env vars
- Reverb Docker container setup specifics
- Caddy WebSocket proxy matcher configuration
- useGeneration composable internal state management

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- GenerationStarted/Completed/Failed events from Phase 8 — already implement ShouldBroadcast on PrivateChannel
- Generation model with status lifecycle methods
- shadcn-vue toast component (useToast) already available
- Caddy reverse proxy in `docker/caddy/Caddyfile` — needs WebSocket route added
- compose.yaml with existing services

### Established Patterns
- Vite env vars prefixed with `VITE_` in `clients/vue/.env`
- Pinia stores in `clients/vue/src/stores/`
- Composables pattern not yet established (this is the first)
- Axios client configured in `clients/vue/src/lib/axios.ts`

### Integration Points
- `compose.yaml` — add Reverb service
- `docker/caddy/Caddyfile` — add wss://ws.saas.test route
- `backend/config/broadcasting.php` — configure Reverb driver
- `clients/vue/src/composables/` — new directory for useChannel, useGeneration
- `clients/vue/package.json` — add laravel-echo and pusher-js

</code_context>

<specifics>
## Specific Ideas

No specific requirements — open to standard Laravel Echo + Reverb approaches.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>
