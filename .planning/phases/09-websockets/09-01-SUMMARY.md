---
phase: 09-websockets
plan: "01"
subsystem: infra
tags: [reverb, websockets, broadcasting, docker, caddy, laravel]

# Dependency graph
requires:
  - phase: 08-async-ai-jobs
    provides: "GenerationCompleted/Started/Failed events that ShouldBroadcast on PrivateChannel user.{id}"
provides:
  - "Laravel Reverb installed and configured as the default broadcaster"
  - "Private channel user.{id} with owner-only auth guard"
  - "Presence channel scaffold for multi-user products"
  - "Reverb Docker service reusing PHP image"
  - "wss://ws.saas.test Caddy proxy to reverb:8080"
affects: [09-02-vue-websocket-composables]

# Tech tracking
tech-stack:
  added: [laravel/reverb]
  patterns:
    - "Reverb reuses docker/php Dockerfile — no separate PHP image needed"
    - "Caddy auto-proxies WebSocket upgrades — no special matcher needed for Reverb"
    - "Reverb env vars split: REVERB_HOST=reverb (internal Docker) vs VITE_REVERB_HOST=ws.saas.test (browser)"

key-files:
  created:
    - backend/config/broadcasting.php
    - backend/config/reverb.php
    - backend/routes/channels.php
  modified:
    - backend/bootstrap/app.php
    - backend/.env.example
    - compose.yaml
    - docker/caddy/Caddyfile
    - docker/scripts/setup.sh

key-decisions:
  - "Reverb Docker service reuses docker/php Dockerfile — same PHP extensions, same app code volume mount"
  - "No port mapping for Reverb — Caddy proxies wss://ws.saas.test to reverb:8080 internally"
  - "REVERB_HOST=reverb (Docker service name) for server-side broadcasting; VITE_REVERB_HOST=ws.saas.test for browser Echo client"
  - "No custom broadcasting auth controller — Laravel default /broadcasting/auth works with Sanctum Bearer token"
  - "ws.saas.test added to /etc/hosts via setup.sh DOMAINS; cert wildcard *.saas.test already covers it"

patterns-established:
  - "Channel auth: string cast comparison (string) $user->id === (string) $id handles UUID and int IDs safely"
  - "Presence channel scaffold uses ['guards' => ['sanctum']] for token auth"

requirements-completed: [WS-01, WS-02, WS-03, WS-04]

# Metrics
duration: 15min
completed: 2026-04-03
---

# Phase 09 Plan 01: Reverb Backend Infrastructure Summary

**Laravel Reverb installed with private/presence channel auth, running as a Docker service proxied at wss://ws.saas.test via Caddy**

## Performance

- **Duration:** ~15 min
- **Started:** 2026-04-03T13:20:00Z
- **Completed:** 2026-04-03T13:35:00Z
- **Tasks:** 2
- **Files modified:** 8

## Accomplishments
- Installed `laravel/reverb` and published `config/broadcasting.php` + `config/reverb.php`
- Configured `reverb` as the default broadcast driver with correct env-driven host/port/scheme split for Docker vs browser
- Created `routes/channels.php` with private `user.{id}` channel (owner-only string-cast comparison) and presence channel scaffold
- Registered channels route in `bootstrap/app.php` via `withRouting(channels:)`
- Added `reverb` Docker service to `compose.yaml` reusing the PHP Dockerfile, running `reverb:start --host=0.0.0.0 --port=8080`
- Added `https://ws.{$APP_DOMAIN}` Caddy block proxying to `reverb:8080`
- Added `ws.$APP_DOMAIN` to setup.sh DOMAINS for /etc/hosts registration

## Task Commits

Each task was committed atomically:

1. **Task 1: Install Reverb, configure broadcasting and channel authorization** - `bffa063` (feat)
2. **Task 2: Add Reverb Docker service and Caddy WebSocket proxy** - `9cfcfca` (feat)

## Files Created/Modified
- `backend/config/broadcasting.php` - Reverb as default driver, env-driven options
- `backend/config/reverb.php` - Reverb server config with Redis scaling support
- `backend/routes/channels.php` - Private user.{id} channel + presence channel scaffold
- `backend/bootstrap/app.php` - Added channels: route registration
- `backend/.env.example` - Added REVERB_APP_ID/KEY/SECRET/HOST/PORT/SCHEME + VITE_REVERB_* vars
- `compose.yaml` - Added reverb service (PHP Dockerfile) + caddy depends_on reverb
- `docker/caddy/Caddyfile` - Added https://ws.{$APP_DOMAIN} block proxying reverb:8080
- `docker/scripts/setup.sh` - Added ws.$APP_DOMAIN to DOMAINS for /etc/hosts

## Decisions Made
- Reverb Docker service reuses `docker/php` Dockerfile — no separate image; same app code mounted
- No port mapping for Reverb — internal Docker network routes caddy → reverb:8080
- REVERB_HOST=reverb for server-to-server broadcasting; VITE_REVERB_HOST=ws.saas.test for browser client
- No custom broadcasting auth controller needed — Laravel's `/broadcasting/auth` endpoint works with Sanctum Bearer token out of the box
- String cast comparison in channel auth handles both UUID and integer user IDs safely

## Deviations from Plan

None - plan executed exactly as written. The `reverb:install` command failed in non-TTY context but had already published config files via composer post-install hooks; files were present and correct.

## Issues Encountered
- `php artisan reverb:install --no-interaction` failed with TTY error in non-interactive shell, but `config/broadcasting.php`, `config/reverb.php`, and `routes/channels.php` were already created by composer post-install scripts. Verified all files existed with correct content before proceeding.

## User Setup Required
None - no external service configuration required. All Reverb config uses local Docker env vars pre-filled in `.env.example`.

## Next Phase Readiness
- Reverb backend fully configured and ready for Phase 09-02 Vue WebSocket composables
- `useChannel`, `usePresenceChannel`, and `useGeneration` composables can connect to `wss://ws.saas.test` using `VITE_REVERB_*` env vars
- Broadcasting auth route `/broadcasting/auth` is registered and Sanctum-protected

---
*Phase: 09-websockets*
*Completed: 2026-04-03*
