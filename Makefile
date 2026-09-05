SHELL := /bin/bash
DC := docker compose

.PHONY: up down provision wp shell logs test lint phpcs assets assets-watch audit backup deploy-staging deploy-prod cf-plan cf-apply

up:            ## Start the stack
	@test -f .env || cp .env.example .env
	composer install
	$(DC) up -d --build

down:
	$(DC) down

provision:     ## Install WP, activate plugins, configure WooCommerce, seed catalog
	$(DC) run --rm cli bash /scripts/provision.sh

wp:            ## Run WP-CLI: make wp ARGS="plugin list"
	$(DC) run --rm cli wp $(ARGS)

logs:
	$(DC) logs -f --tail=100

test:
	vendor/bin/phpunit

lint:
	composer lint

phpcs:
	vendor/bin/phpcs

assets:
	cd wp-content/themes/harbor-elementor && npm ci && npm run build

assets-watch:
	cd wp-content/themes/harbor-elementor && npm run watch

audit:         ## Plugin updates + Harbor security/perf audit
	composer audit:plugins || true
	$(DC) run --rm cli wp harbor audit

backup:
	./infra/godaddy/backup.sh

deploy-staging:
	./infra/godaddy/deploy.sh staging

deploy-prod:
	./infra/godaddy/deploy.sh production

cf-plan:
	cd infra/cloudflare && terraform init -upgrade && terraform plan

cf-apply:
	cd infra/cloudflare && terraform apply
