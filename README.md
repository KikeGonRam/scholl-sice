# SICE - Plataforma de Gestion Escolar

SICE es una plataforma de administracion escolar construida con Laravel 12 + Inertia.js v2 + Vue 3.

Esta pensada para multiples escuelas (rutas bajo `s/{school}`) y dashboards por rol (Super Admin, Admin de Escuela, Docente, Cajero, Coordinador, Secretaria, Prefecto, Orientador, Alumno, Tutor/Padre).

## Etiquetas

Tecnologias: [Laravel](https://laravel.com) [PHP](https://www.php.net) [Inertia.js](https://inertiajs.com) [Vue](https://vuejs.org) [Tailwind CSS](https://tailwindcss.com) [Vite](https://vitejs.dev) [MySQL](https://www.mysql.com) [Redis](https://redis.io) [Docker](https://www.docker.com) [Nginx](https://nginx.org) [Fortify](https://laravel.com/docs/12.x/fortify) [Sanctum](https://laravel.com/docs/12.x/sanctum) [Ziggy](https://github.com/tighten/ziggy) [Spatie Permission](https://spatie.be/docs/laravel-permission) [Mailpit](https://github.com/axllent/mailpit) [phpMyAdmin](https://www.phpmyadmin.net) [Laravel Pint](https://laravel.com/docs/12.x/pint)

Herramientas de apoyo (opcionales): [Codex](https://github.com/openai/codex) [GitHub Copilot](https://github.com/features/copilot) [Gemini](https://ai.google.dev/gemini-api) [Qwen](https://github.com/QwenLM/Qwen)

## Stack Tecnologico

- Backend: Laravel 12, PHP 8.4
- Autenticacion: Fortify (stack Jetstream), Sanctum
- Roles y permisos: Spatie Laravel Permission
- Frontend: Inertia.js v2, Vue 3, Tailwind CSS v3, Ziggy
- Infra: MySQL 8.4, Redis 7, Mailpit
- Desarrollo: Docker Compose (PHP-FPM + Nginx + Node/Vite)

## Requisitos (sin Docker)

- PHP 8.4+
- Composer 2+
- Node 20+
- MySQL 8.4+
- Redis 7+

## Instalacion Local (sin Docker)

1. Instalar dependencias:

```bash
composer install
npm install
```

2. Preparar el entorno:

```bash
cp .env.example .env
php artisan key:generate
```

3. Ejecutar migraciones:

```bash
php artisan migrate
```

4. Levantar servicios de desarrollo:

```bash
php artisan serve
php artisan queue:work
npm run dev
```

## Stack Docker

Este repositorio incluye un stack completo local:

- `app` (PHP-FPM 8.4)
- `nginx`
- `mysql` (8.4)
- `redis`
- `mailpit`
- `phpmyadmin`
- `node` (Vite)

### Inicio Rapido

Recomendado (multi-plataforma):

```bash
cp .env.docker .env
docker compose up -d --build
docker compose exec app composer install --no-interaction
docker compose exec node npm install --no-audit --no-fund
docker compose exec app php artisan key:generate --force
docker compose exec app php artisan migrate --force
```

Instalacion por script (requiere `sh`, por ejemplo Git Bash/WSL en Windows):

```bash
cp .env.docker .env
sh scripts/install.sh
```

O con Makefile:

```bash
cp .env.docker .env
make up
make install
make key
make migrate
```

`APP_KEY` no se incluye en el repositorio: `key:generate` crea una distinta en el `.env` de cada instalacion.
MySQL, Redis, phpMyAdmin y Mailpit solo aceptan conexiones desde esta misma computadora (`127.0.0.1`).

### Endpoints

- App: http://localhost:8080
- phpMyAdmin: http://localhost:8082
- Mailpit: http://localhost:8025
- Vite: http://localhost:5173
- MySQL (host): `127.0.0.1:3307` (contenedor: 3306)
- Redis (host): `127.0.0.1:6380` (contenedor: 6379)

### Comandos Docker Comunes

```bash
make up
make down
make logs
make shell
make test
```

### Comandos Artisan Comunes (Docker)

```bash
docker compose exec -T app php artisan route:list
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
docker compose exec -T app php artisan test --compact
```

### Estilo de Codigo (PHP)

```bash
docker compose exec -T app vendor/bin/pint --dirty --format agent
```

## Perfil de Rendimiento (Prompt #14)

Incluye:

- Indices de alto impacto en migracion `2026_03_14_235657_add_performance_indexes_to_all_tables.php`
- Seeder masivo `database/seeders/MassDataSeeder.php`
- Seed pesado opcional via `.env`: `SEED_MASS_DATA=true`
- Servicio cacheado de reportes de finanzas `CachedIncomeReportService`
- Rate limiters:
  - `reports`: 30 req/min
  - `exports`: 10 req/min
- Prevencion de lazy loading en no-produccion (`AppServiceProvider`)
- Paginacion tipo cursor para mensajeria de alumnos
- Componente reutilizable de paginacion UI

### Ejecutar Seed Pesado

```bash
php artisan migrate:fresh
SEED_MASS_DATA=true php artisan db:seed
```

### Chequeos Basicos de Performance

```bash
php artisan test tests/Unit/CachedIncomeReportServiceTest.php tests/Feature/RateLimiterTest.php
php artisan route:list | grep throttle
```

## CI/CD

Workflow de GitHub Actions: `.github/workflows/ci.yml`

Pasos del pipeline:

1. Setup de PHP y Node
2. Levanta servicios MySQL + Redis
3. Instala dependencias Composer y npm
4. Ejecuta migraciones
5. Corre el suite de tests
6. Compila assets del frontend

## Notas

- `.env.example` usa Redis como cache por defecto.
- En desarrollo local sin Docker, asegurate de tener Redis corriendo.
- Algunas advertencias TypeScript existentes en composables son previas y no estan relacionadas a Docker/performance.
