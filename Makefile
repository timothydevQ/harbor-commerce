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
