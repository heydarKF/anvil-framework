# Makefile for Anvil Framework
# Usage: make <target>

.PHONY: help install update test lint lint-fix analyse serve migrate seed clean cache-clear storage-link

# Default target
help:
	@echo "Anvil Framework - Development Commands"
	@echo ""
	@echo "Setup:"
	@echo "  make install       Install dependencies"
	@echo "  make update        Update dependencies"
	@echo "  make setup         Full setup (install + migrate + seed)"
	@echo ""
	@echo "Development:"
	@echo "  make serve         Start PHP dev server (localhost:8000)"
	@echo "  make test          Run test suite"
	@echo "  make lint          Check code style"
	@echo "  make lint-fix      Fix code style automatically"
	@echo "  make analyse       Run static analysis (PHPStan)"
	@echo ""
	@echo "Database:"
	@echo "  make migrate       Run migrations"
	@echo "  make migrate-rollback  Rollback last migration"
	@echo "  make migrate-reset     Reset all migrations"
	@echo "  make seed          Run database seeders"
	@echo ""
	@echo "Maintenance:"
	@echo "  make cache-clear   Clear all caches"
	@echo "  make storage-link  Create storage symbolic link"
	@echo "  make clean         Clean vendor and caches"
	@echo ""
	@echo "CI/CD:"
	@echo "  make ci            Run full CI pipeline (lint + analyse + test)"

# Setup
install:
	composer install --optimize-autoloader

update:
	composer update --optimize-autoloader

setup: install migrate seed
	@echo "✅ Setup complete!"

# Development
serve:
	php -S localhost:8000 -t public

test:
	php tests/run-all.php

lint:
	vendor/bin/php-cs-fixer fix --dry-run --diff

lint-fix:
	vendor/bin/php-cs-fixer fix

analyse:
	vendor/bin/phpstan analyse --memory-limit=512M

# Database
migrate:
	php bin/console migrate run

migrate-rollback:
	php bin/console migrate rollback

migrate-reset:
	php bin/console migrate reset

seed:
	php bin/console seed

# Maintenance
cache-clear:
	@echo "Clearing caches..."
	@rm -rf Storage/cache/data/*
	@rm -rf Storage/cache/views/*
	@rm -rf Storage/cache/locks/*
	@echo "✅ Caches cleared"

storage-link:
	@php -r "symlink('Storage/app/public', 'public/storage');"
	@echo "✅ Storage link created"

clean:
	@echo "Cleaning..."
	@rm -rf vendor
	@rm -rf Storage/cache/data/*
	@rm -rf Storage/cache/views/*
	@rm -rf Storage/cache/locks/*
	@rm -rf Storage/logs/*
	@composer install --optimize-autoloader
	@echo "✅ Clean complete"

# CI Pipeline
ci: lint analyse test
	@echo "✅ CI pipeline passed!"

# Quick aliases
t: test
l: lint
lf: lint-fix
a: analyse
m: migrate
s: seed
c: cache-clear