#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/metrics \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ ! -L public/storage ]; then
    php artisan storage:link || true
fi

php artisan package:discover --ansi --no-interaction || true

if [ "${DB_CONNECTION:-sqlite}" = "mysql" ]; then
    echo "[entrypoint] Waiting for MySQL at ${DB_HOST:-db}:${DB_PORT:-3306}..."
    attempts=0
    until php -r '
        $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "db", getenv("DB_PORT") ?: "3306", getenv("DB_DATABASE") ?: "furni_db");
        new PDO($dsn, getenv("DB_USERNAME") ?: "furni", getenv("DB_PASSWORD") ?: "");
    ' >/dev/null 2>&1; do
        attempts=$((attempts + 1))
        if [ "$attempts" -ge 30 ]; then
            echo "[entrypoint] MySQL did not become ready in time." >&2
            exit 1
        fi
        sleep 2
    done
    echo "[entrypoint] MySQL connection established."
fi

php artisan migrate --force --no-interaction

if [ "${RUN_SEEDERS:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan config:clear --no-interaction
php artisan route:clear --no-interaction
php artisan view:clear --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec "$@"
