# SaaS Starter (B2C)

A lightweight GitHub template for bootstrapping independent B2C SaaS products — web and mobile — without prescribing business logic. Built on Laravel 11 + Vue 3 SPA + Capacitor, it provides auth, subscriptions (RevenueCat), file storage (DigitalOcean Spaces), async AI job pipeline, real-time WebSockets (Reverb), and a Filament superadmin panel out of the box. Clone the template, run `make install`, and have a fully working HTTPS dev environment running locally in under 30 minutes.

## Architecture

```
Browser
  │
  ▼
Caddy (HTTPS reverse proxy — mkcert certs)
  ├── api.<domain>    → Nginx → PHP-FPM (Laravel 11)
  ├── vue.<domain>    → Vite dev server (Vue 3 SPA)
  └── react.<domain>  → Vite dev server (React placeholder)

Backing services:
  PostgreSQL   — primary database
  Redis        — cache, queues, Reverb pub/sub
  Mailpit      — email catcher (dev only)
  Meilisearch  — full-text search
```

Request flow: `Browser → Caddy (HTTPS) → Nginx → PHP-FPM (Laravel)`  
SPA flow: `Browser → Caddy (HTTPS) → Vite dev server`  
API proxy (dev): `Vite → nginx:80` (Docker service-to-service, no TLS)

## Prerequisites

- **Docker Desktop** — [download](https://www.docker.com/products/docker-desktop/)
- **mkcert** — auto-installed on macOS via Homebrew during `make install`; on Linux/Windows see [mkcert docs](https://github.com/FiloSottile/mkcert#installation)

That's it. No local PHP, Node.js, or Composer required.

## Quick Start

```bash
git clone https://github.com/your-org/saas-template-b2c.git my-app
cd my-app

# (Optional) Customize your domain and ports before install:
cp .env.example .env
# Edit .env → APP_DOMAIN=myapp.local, FORWARD_HTTPS_PORT=8443, etc.

make install   # first-time: certs, hosts, build, deps, migrate
make dev       # start all services (Ctrl+C to stop)
```

Then open `https://vue.<your-domain>:<port>` in your browser (default: https://vue.saas.test:8443).

> If you see a certificate warning, run `mkcert -install` and restart your browser.

## Configuration

All dev environment settings live in a single **root `.env`** file (auto-created from `.env.example` on first `make install`):

```env
# Domain — change to match your project (e.g., myapp.local, coolproject.dev)
APP_DOMAIN=saas.test

# Ports — host-side ports mapped to containers
FORWARD_HTTPS_PORT=8443
FORWARD_HTTP_PORT=8080
FORWARD_DB_PORT=5432
FORWARD_REDIS_PORT=6379
FORWARD_MAILPIT_PORT=1025
FORWARD_MAILPIT_DASHBOARD_PORT=8025
FORWARD_MEILISEARCH_PORT=7700

# Database
DB_DATABASE=saas
DB_USERNAME=sail
DB_PASSWORD=secret
```

`make install` reads these values and generates:
- mkcert certificates for `*.<APP_DOMAIN>`
- `/etc/hosts` entries for `api.<APP_DOMAIN>`, `vue.<APP_DOMAIN>`, `react.<APP_DOMAIN>`
- `backend/.env` with all URLs templated from `APP_DOMAIN` and `FORWARD_HTTPS_PORT`

To change domains or ports later, edit `.env`, run `make clean`, then `make install` again.

## Directory Structure

```
.
├── backend/                # Laravel 11 API
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── .env.example        # Template — placeholders filled by setup.sh
│   └── composer.json
├── clients/
│   ├── vue/                # Vue 3 SPA (primary client)
│   │   ├── src/
│   │   │   ├── components/
│   │   │   ├── layouts/
│   │   │   ├── pages/
│   │   │   ├── stores/
│   │   │   └── lib/
│   │   ├── vite.config.ts
│   │   └── package.json
│   └── react/              # React client (placeholder)
│       ├── src/
│       ├── vite.config.ts
│       └── package.json
├── docker/
│   ├── caddy/              # Caddyfile (HTTPS reverse proxy config)
│   ├── nginx/              # Nginx server block config
│   ├── php/                # PHP-FPM Dockerfile
│   ├── vue/                # Vue Vite Dockerfile
│   ├── certs/              # mkcert certificates (gitignored)
│   └── scripts/
│       ├── setup.sh        # install: certs, hosts, build, migrate
│       └── cleanup.sh      # clean: remove hosts entries, tear down
├── .planning/              # GSD workflow artifacts
├── .env.example            # Root config template (domain, ports, DB)
├── compose.yaml            # Docker Compose orchestration
├── Makefile                # Developer interface (run `make help`)
└── README.md
```

## Make Targets

Run `make help` to see all targets with descriptions.

| Target | Description |
|--------|-------------|
| `make install` | First-time setup: mkcert certs, /etc/hosts, Docker build, deps, migrate |
| `make dev` | Start all services in foreground (Ctrl+C to stop) |
| `make devd` | Start all services in background (detached) |
| `make stop` | Stop all services (`docker compose down`) |
| `make clean` | Full cleanup: containers, volumes, /etc/hosts entries, certs |
| `make logs` | Tail logs for all services |
| `make logs-php` | Tail PHP/Laravel logs only |
| `make logs-vue` | Tail Vue Vite dev server logs only |
| `make shell` | Open bash shell in PHP container |
| `make artisan cmd="..."` | Run Artisan command (e.g. `make artisan cmd="migrate:status"`) |
| `make migrate` | Run database migrations |
| `make seed` | Run database seeders |
| `make fresh` | Fresh migration + seed (`migrate:fresh --seed`) |
| `make test` | Run PHPUnit tests |
| `make composer cmd="..."` | Run Composer command in PHP container |
| `make npm-vue cmd="..."` | Run npm command in Vue client container |
| `make npm-react cmd="..."` | Run npm command in React client container |
| `make build-vue` | Build Vue client for production |
| `make verify` | Smoke test: check all services respond |

## Services & URLs

With default settings (`APP_DOMAIN=saas.test`, `FORWARD_HTTPS_PORT=8443`):

| Service | URL | Notes |
|---------|-----|-------|
| Laravel API | https://api.saas.test:8443 | Sanctum token auth, API routes |
| Vue SPA | https://vue.saas.test:8443 | Primary client with HMR |
| React | https://react.saas.test:8443 | Placeholder client |
| Mailpit | http://localhost:8025 | Email testing UI |
| PostgreSQL | localhost:5432 | Database (user: sail) |
| Redis | localhost:6379 | Cache / queue |
| Meilisearch | http://localhost:7700 | Search dashboard |

## Troubleshooting

### Certificate trust issues

Run the following to install the mkcert root CA in your system trust store:

```bash
mkcert -install
```

Then restart your browser. If the issue persists, re-run `make install` to regenerate certs.

### /etc/hosts not updated

`make install` requires `sudo` to update `/etc/hosts`. If it fails silently, add entries manually:

```
127.0.0.1 api.<your-domain>   # saas-template
127.0.0.1 vue.<your-domain>   # saas-template
127.0.0.1 react.<your-domain> # saas-template
```

### Port conflicts

If your configured port is already in use, change `FORWARD_HTTPS_PORT` in `.env`:

```env
FORWARD_HTTPS_PORT=9443
```

Then run `make clean && make install`.

### Container build failures

If a build fails with stale cache:

```bash
docker compose build --no-cache
make dev
```

### PHP extension issues

If PHP is missing an extension, add it to `docker/php/Dockerfile`:

```dockerfile
RUN docker-php-ext-install pdo_pgsql redis
```

Then rebuild: `docker compose build php`.

### Vue HMR not working

HMR connects via WSS through Caddy. Ensure:
1. Caddy is running and certs are trusted (`mkcert -install`)
2. Your domain resolves to 127.0.0.1 (check `/etc/hosts`)
3. Vite config reads `APP_DOMAIN` and `FORWARD_HTTPS_PORT` from env

## Cleanup

```bash
make clean
```

This removes:
- Docker containers and volumes
- `/etc/hosts` entries added by `make install` (tagged with `# saas-template`)
- mkcert certificates in `docker/certs/`

**Manual cleanup** (if `make clean` is unavailable):

```bash
# Remove Docker containers and volumes
docker compose down -v

# Remove /etc/hosts entries
sudo sed -i '' '/saas-template/d' /etc/hosts

# Remove certs
rm -rf docker/certs/
```
