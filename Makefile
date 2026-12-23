.PHONY: up down build shell key migrate fresh seed test logs queue install restart

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build --no-cache

restart:
	docker compose down && docker compose up -d

shell:
	docker compose exec app sh

# Primera instalación completa: dependencias, clave, migraciones y datos de ejemplo.
install:
	sh scripts/install.sh

deps:
	docker compose exec app composer install
	docker compose exec node npm ci

key:
	docker compose exec app php artisan key:generate --force

migrate:
	docker compose exec app php artisan migrate --force

fresh:
	docker compose exec app php artisan migrate:fresh --seed --force

seed:
	docker compose exec app php artisan db:seed --force

test:
	docker compose exec app php artisan test

logs:
	docker compose logs -f --tail=150

queue:
	docker compose exec app php artisan queue:work --tries=1
