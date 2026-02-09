.PHONY: up down build install migrate test lint analyze cc

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

install:
	composer install

migrate:
	php bin/console doctrine:migrations:migrate --no-interaction

test:
	php vendor/bin/phpunit

test-coverage:
	XDEBUG_MODE=coverage php vendor/bin/phpunit --coverage-text

lint:
	php vendor/bin/php-cs-fixer fix --dry-run --diff

lint-fix:
	php vendor/bin/php-cs-fixer fix

analyze:
	php vendor/bin/phpstan analyse src --level=6

cc:
	php bin/console cache:clear

worker:
	php bin/console messenger:consume async -vv

db-create:
	php bin/console doctrine:database:create --if-not-exists

db-diff:
	php bin/console doctrine:migrations:diff

db-reset:
	php bin/console doctrine:database:drop --force --if-exists
	php bin/console doctrine:database:create
	php bin/console doctrine:migrations:migrate --no-interaction
