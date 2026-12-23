# Puesta en producción

El `docker-compose.yml` del repositorio es para desarrollo: incluye phpMyAdmin y contraseñas de ejemplo. No lo uses en un servidor público.

## Configuración

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio
APP_LOCALE=es
SESSION_SECURE_COOKIE=true

SICE_ADMIN_EMAIL=
SICE_ADMIN_PASSWORD=
```

Completa también `DB_*`, `REDIS_*` y `MAIL_*`. Si dejas vacía `SICE_ADMIN_PASSWORD`, el primer `db:seed` genera una contraseña y la muestra una sola vez.

## Primera instalación

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force     # solo roles y super-administrador
php artisan optimize
```

El servidor web debe apuntar a `public/`, y PHP necesita escribir en `storage/` y `bootstrap/cache/`.

## Procesos permanentes

- **Cola**, para los recibos: `php artisan queue:work --tries=3`, bajo Supervisor o systemd.
- **Tareas programadas**, para los cargos vencidos:

```cron
* * * * * cd /ruta/a/sice && php artisan schedule:run >> /dev/null 2>&1
```

`GET /up` responde 200 mientras la aplicación funciona.

## Actualizar

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Antes, respalda la base de datos y `storage/app`, y revisa las notas de [CHANGELOG.md](../CHANGELOG.md).

## Lista de revisión

- [ ] HTTPS activo y `APP_DEBUG=false`
- [ ] `APP_KEY` propia y guardada en un lugar seguro
- [ ] Contraseña del super-administrador cambiada y verificación en dos pasos activada
- [ ] MySQL y Redis sin acceso desde internet
- [ ] Respaldo diario de la base de datos y de `storage/app/private`
- [ ] Aviso de privacidad publicado: el sistema guarda datos de menores de edad
