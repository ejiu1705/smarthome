#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"

# Dynamically bind Apache to $PORT (Vercel defaults to 80 or sets PORT)
if [ "$PORT" != "80" ]; then
    sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
    sed -ri -e "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf
fi

# Ensure runtime writable directories exist
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# When running with ephemeral SQLite (e.g. demo/preview on Vercel without external DB), initialize /tmp db
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/tmp/smarthome.sqlite}"
    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
        chown www-data:www-data "$DB_FILE"
        chmod 664 "$DB_FILE"
    fi
fi

# Link public storage if not present
php artisan storage:link --no-interaction >/dev/null 2>&1 || true

# Run migrations and idempotent seeder (non-fatal if external DB is temporarily unreachable)
php artisan migrate --seed --force --no-interaction || echo "[WARN] Migrate/seed skipped or failed; check DB env vars"

# Warm route & view caches (avoid config:cache so runtime env vars remain dynamic)
php artisan route:cache --no-interaction || true
php artisan view:cache --no-interaction || true

exec apache2-foreground
