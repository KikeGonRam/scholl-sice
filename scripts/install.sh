#!/usr/bin/env sh
# Instala SICE para desarrollo con Docker. Se puede repetir sin perder datos.
set -eu

cd "$(dirname "$0")/.."

if ! docker compose version >/dev/null 2>&1; then
  echo "Se necesita Docker con Compose v2." >&2
  exit 1
fi

app() { docker compose exec -T app "$@"; }

echo "[1/5] Preparando el .env"
[ -f .env ] || cp .env.docker .env

echo "[2/5] Levantando los contenedores"
docker compose up -d --build

echo "[3/5] Instalando dependencias de PHP"
app composer install --no-interaction --no-progress
# En Linux, PHP corre con otro usuario y necesita escribir aquí.
app chmod -R a+rwX storage bootstrap/cache

echo "[4/5] Clave, archivos públicos y base de datos"
# Una clave nueva cerraría las sesiones y volvería ilegible lo ya cifrado.
grep -q '^APP_KEY=base64:' .env || app php artisan key:generate --force
app sh -c '[ -e public/storage ] || php artisan storage:link'
app php artisan migrate --seed --force

# Sin config:cache: con la configuración en caché, las pruebas usarían (y
# borrarían) la base de datos de desarrollo.
app php artisan optimize:clear

echo "[5/5] Esperando a Vite (la primera vez instala las dependencias)"
i=0
until curl -fsS http://127.0.0.1:5173/@vite/client >/dev/null 2>&1; do
  i=$((i + 1))
  if [ "$i" -ge 90 ]; then
    echo "Vite no respondió. Revisa: docker compose logs node" >&2
    exit 1
  fi
  sleep 2
done

echo
echo "Listo:"
echo "  Aplicación  http://localhost:8080  (admin.escuela@sice.test / password)"
echo "  Correos     http://localhost:8025"
echo "  phpMyAdmin  http://localhost:8082"
