#!/usr/bin/env sh
set -eu

if ! command -v docker >/dev/null 2>&1; then
  echo "Docker is required but was not found in PATH."
  exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
  echo "Docker Compose v2 is required."
  exit 1
fi

echo "[1/8] Preparing environment"
[ -f .env ] || cp .env.docker .env


echo "[2/8] Building containers"
docker compose build

echo "[3/8] Starting stack"
docker compose up -d

echo "[4/8] Installing PHP dependencies"
docker compose exec app composer install --no-interaction

echo "[5/8] Installing Node dependencies"
docker compose exec node npm install --no-audit --no-fund

echo "[6/8] Generating application key"
docker compose exec app php artisan key:generate --force

echo "[7/8] Running migrations"
docker compose exec app php artisan migrate --force

echo "[8/8] Caching config and routes"
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache

echo "Done."
echo "App:       http://localhost:8080"
echo "phpMyAdmin http://localhost:8082"
echo "Mailpit:   http://localhost:8025"
