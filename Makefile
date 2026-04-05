.PHONY: install dev devd stop clean logs logs-php logs-vue shell artisan migrate seed fresh test composer npm-vue npm-react build-vue android ios verify help

# Load .env if it exists
-include .env
export

APP_DOMAIN ?= saas.test
FORWARD_HTTPS_PORT ?= 443
PORT_SUFFIX := $(if $(filter 443,$(FORWARD_HTTPS_PORT)),,$(addprefix :,$(FORWARD_HTTPS_PORT)))

# Default target
help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-15s\033[0m %s\n", $$1, $$2}'

install: ## First-time setup: certs, hosts, build, install, migrate
	@bash docker/scripts/setup.sh

dev: ## Start all services (foreground logs)
	@if command -v valet >/dev/null 2>&1 && valet status 2>/dev/null | grep -q running; then \
		echo "Stopping Laravel Valet (frees port 443)..."; \
		valet stop; \
	fi
	docker compose up -d --wait && docker compose logs -f

devd: ## Start all services in background
	@if command -v valet >/dev/null 2>&1 && valet status 2>/dev/null | grep -q running; then \
		echo "Stopping Laravel Valet (frees port 443)..."; \
		valet stop; \
	fi
	docker compose up -d --wait || true
	@echo "Services started. Run 'make verify' to check status."

stop: ## Stop all services (restarts Valet if installed)
	docker compose down
	@if command -v valet >/dev/null 2>&1; then \
		echo "Restarting Laravel Valet..."; \
		valet start 2>/dev/null || true; \
	fi

clean: ## Full cleanup: containers, volumes, hosts, certs
	@bash docker/scripts/cleanup.sh

logs: ## Tail logs for all services
	docker compose logs -f

logs-php: ## Tail PHP/Laravel logs
	docker compose logs -f php

logs-vue: ## Tail Vue Vite dev server logs
	docker compose logs -f vue

shell: ## Open bash shell in PHP container
	docker compose exec php sh

artisan: ## Run artisan command (usage: make artisan cmd="migrate")
	docker compose exec php php /var/www/html/artisan $(cmd)

migrate: ## Run database migrations
	docker compose exec php php /var/www/html/artisan migrate

seed: ## Run database seeders
	docker compose exec php php /var/www/html/artisan db:seed

fresh: ## Fresh migration + seed
	docker compose exec php php /var/www/html/artisan migrate:fresh --seed

test: ## Run PHPUnit tests
	docker compose exec php php /var/www/html/artisan test

composer: ## Run composer command (usage: make composer cmd="require foo/bar")
	docker compose exec php composer $(cmd) --working-dir=/var/www/html

npm-vue: ## Run npm command in Vue client (usage: make npm-vue cmd="install foo")
	docker compose exec vue npm $(cmd)

npm-react: ## Run npm command in React client (usage: make npm-react cmd="install foo")
	docker compose exec react npm $(cmd)

build-vue: ## Build Vue client for production
	docker compose exec vue npm run build

android: ## Sync and open Android Studio for mobile dev
	cd clients/vue && CAPACITOR_SERVER_URL=http://10.0.2.2:8080 npx cap sync android && npx cap open android

ios: ## Sync and open Xcode for mobile dev
	cd clients/vue && CAPACITOR_SERVER_URL=http://localhost:8080 npx cap sync ios && npx cap open ios

verify: ## Smoke test: check all services are responding
	@echo "Checking services..."
	@curl -sko /dev/null -w '' https://api.$(APP_DOMAIN)$(PORT_SUFFIX)/ 2>/dev/null && echo "  API:   OK" || echo "  API:   FAIL (try: make dev)"
	@curl -sk https://vue.$(APP_DOMAIN)$(PORT_SUFFIX) 2>/dev/null | grep -q "SaaS" && echo "  Vue:   OK" || echo "  Vue:   FAIL"
	@curl -sk https://react.$(APP_DOMAIN)$(PORT_SUFFIX) 2>/dev/null | grep -q "SaaS" && echo "  React: OK" || echo "  React: FAIL"
	@curl -s http://localhost:8025 2>/dev/null | grep -q "Mailpit" && echo "  Mail:  OK" || echo "  Mail:  FAIL"
	@curl -so /dev/null -w '%{http_code}' http://localhost:${FORWARD_PGADMIN_PORT:-5050} 2>/dev/null | grep -q "200\|302" && echo "  pgAdmin: OK" || echo "  pgAdmin: FAIL"
	@echo "Done."
