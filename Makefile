.PHONY: build up down ps test test-unit test-api stan cs e2e

build:           ## Собрать образы
	docker compose build

up:              ## Поднять приложение (http://localhost:8080)
	docker compose up -d --build

down:            ## Остановить и удалить контейнеры
	docker compose down

ps:              ## Статус контейнеров
	docker compose ps

test:            ## Все PHP-тесты (unit + api) внутри Docker
	docker compose run --build --rm app php vendor/bin/phpunit

test-unit:       ## Только unit-тесты
	docker compose run --build --rm app php vendor/bin/phpunit --testsuite unit

test-api:        ## Только контрактные тесты API
	docker compose run --build --rm app php vendor/bin/phpunit --testsuite api

stan:            ## PHPStan внутри Docker
	docker compose run --build --rm app php vendor/bin/phpstan analyse --memory-limit=512M

cs:              ## PHP-CS-Fixer (dry-run) внутри Docker
	docker compose run --build --rm app php vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes

e2e:             ## e2e Playwright внутри Docker (поднимает app и гоняет тесты)
	docker compose up -d --build
	docker compose --profile test run --rm e2e
