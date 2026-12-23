# Instalación

## Con Docker

```bash
sh scripts/install.sh
```

Es equivalente a estos pasos:

```bash
cp .env.docker .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate --force
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate --seed --force
```

El contenedor `node` instala las dependencias de JavaScript y arranca Vite por su cuenta; la primera vez puede tardar un par de minutos.

| Servicio | Dirección |
| --- | --- |
| Aplicación | <http://localhost:8080> |
| Correos de prueba (Mailpit) | <http://localhost:8025> |
| phpMyAdmin | <http://localhost:8082> |
| MySQL | `127.0.0.1:3307` |
| Redis | `127.0.0.1:6380` |

Las bases de datos, phpMyAdmin y Mailpit solo aceptan conexiones de tu propia computadora.

Atajos de `make`: `up`, `down`, `logs`, `shell`, `migrate`, `fresh`, `test`.

> `make fresh` borra la base de datos y vuelve a cargar los datos de ejemplo.

## Sin Docker

Necesitas PHP 8.4 (con `intl`, `gd`, `zip`, `exif` y `pdo_mysql`), Composer 2, Node 22, MySQL 8.4 y Redis 7.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

`.env.example` viene preparado para SQLite. Para usar MySQL, cambia las variables `DB_*`. Si no tienes Redis, pon `CACHE_STORE=database`.

```bash
php artisan storage:link
php artisan migrate --seed
composer run dev
```

`composer run dev` levanta a la vez el servidor, la cola, los registros y Vite, en <http://localhost:8000>.

## Datos de ejemplo

`php artisan migrate --seed` crea la escuela `escuela-demo` con 24 alumnos ficticios, dos grupos, horarios, calificaciones, 20 días de asistencia, cargos, pagos y comunicados. Se puede repetir sin duplicar nada. Las cuentas están en el [README](../README.md#cuentas-de-ejemplo).

Para probar con mucho volumen, usa `SEED_MASS_DATA=true` en el `.env` antes de sembrar.

## Problemas frecuentes

| Síntoma | Solución |
| --- | --- |
| Los textos salen en inglés | Pon `APP_LOCALE=es` en el `.env` y ejecuta `php artisan config:clear` |
| `Vite manifest not found` | Ejecuta `npm run build`, o deja corriendo `npm run dev` |
| `Class "Redis" not found` | Instala la extensión `redis` de PHP o usa `CACHE_STORE=database` |
| El recibo en PDF tarda en aparecer | Falta un trabajador de la cola: `php artisan queue:work` |
| Las pruebas afectan tu base de datos | Tienes la configuración en caché: `php artisan config:clear` |

El proyecto usa npm. `pnpm-lock.yaml` se conserva, pero la referencia es `package-lock.json`.
