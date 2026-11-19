.PHONY: build up down init seed exec logs test test-unit test-feature \
        test-integration \
        test-coverage test-coverage-integration db-test-prepare \
        test-phpstan test-psalm test-phpcs test-phpcbf test-deptrac test-static \
        test-md

# ===== Infrastructure =====

build:
	docker compose build

# --wait blocks until the healthchecks of postgres, redis and rabbitmq pass,
# so a migration right after `up` cannot hit a database that is still starting.
up:
	docker compose up -d --wait

down:
	docker compose down

exec:
	docker compose exec app sh

logs:
	docker compose logs -f

# First run: environment file, images, containers, schema.
init:
	@test -f .env || cp .env.example .env
	docker compose build
	docker compose up -d --wait
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate --force

# Demo data: a catalogue large enough to browse and filter.
seed:
	docker compose exec app php artisan db:seed --force

# ===== Main testing command (runs everything) =====

# Runs all test suites and all static analysis tools.
# Integration tests require the test database to be prepared (see db-test-prepare).
# Markdown lint is not part of this target: run `make test-md` (or `make test-static`,
# which includes it) — it also runs as its own CI step.
test: test-unit test-feature test-integration test-phpstan test-psalm test-phpcs test-deptrac
	@echo "✅ All tests and static analysis checks passed"

# ===== Individual Test Suites =====

# The DB env vars are passed explicitly: the container environment
# (docker-compose `environment:`) is visible as $_SERVER and would win
# over the <env> entries of phpunit.xml.
test-unit:
	docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=vacancies_market_test \
		app php artisan test --testsuite=Unit

test-feature:
	docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=vacancies_market_test \
		app php artisan test --testsuite=Feature

test-integration:
	docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=vacancies_market_test app \
		php vendor/bin/phpunit --configuration=phpunit.integration.xml

# ===== Code Coverage (optional) =====

test-coverage:
	docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=vacancies_market_test \
		app php artisan test --coverage-html=coverage

test-coverage-integration:
	docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=vacancies_market_test app \
		php vendor/bin/phpunit --configuration=phpunit.integration.xml --coverage-html=coverage-integration

# ===== Test Database Preparation =====

db-test-prepare:
	@echo "Creating test database..."
	docker compose exec postgres psql -U vacancies_user -c "CREATE DATABASE vacancies_market_test;" 2>/dev/null || true
	@echo "Running migrations on test database..."
	docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=vacancies_market_test app \
		php artisan migrate --force

# ===== Static Analysis Tools (prefix test-*) =====

test-phpstan:
	docker compose exec app vendor/bin/phpstan analyse --memory-limit=2G

test-psalm:
	docker compose exec app vendor/bin/psalm --no-progress

test-phpcs:
	docker compose exec app vendor/bin/phpcs --standard=phpcs.xml.dist

test-phpcs-fix:
	docker compose exec app vendor/bin/phpcbf --standard=phpcs.xml.dist

test-deptrac:
	docker compose exec app vendor/bin/deptrac analyse

# Run all static analysis tools together (optional convenience)
test-static: test-phpstan test-psalm test-phpcs test-deptrac test-md
	@echo "✅ All static analysis checks passed"

# ===== Markdown (documentation) linting =====

# Lints every Markdown file tracked by git; rules live in .markdownlint.json.
MD_CONFIG ?= .markdownlint.json
MD_FILES := $(shell git ls-files '*.md')
MARKDOWNLINT ?= npx --yes markdownlint-cli2@0.23.3

test-md:
	$(MARKDOWNLINT) --config $(MD_CONFIG) $(MD_FILES)
	@echo "✅ Markdown lint passed"