#!/bin/sh
set -e

if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="$(php artisan key:generate --show)"
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

intentos=0
until php artisan migrate --force; do
    intentos=$((intentos + 1))
    if [ "$intentos" -ge 10 ]; then
        echo "No se pudo conectar a la base de datos." >&2
        exit 1
    fi
    sleep 3
done

php artisan db:seed --class=EscuelaProfesionalSeeder --force

if [ "${SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --force
fi

PUERTO="${PORT:-8080}"
sed -ri "s/^Listen 80$/Listen ${PUERTO}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PUERTO}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
