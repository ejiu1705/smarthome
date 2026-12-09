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

# Ephemeral SQLite (demo without external DB): initialize & migrate synchronously
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/tmp/smarthome.sqlite}"
    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
        chown www-data:www-data "$DB_FILE"
        chmod 664 "$DB_FILE"
    fi
    php artisan migrate --seed --force --no-interaction || echo "[WARN] SQLite migrate/seed skipped"
else
    # External cloud Postgres/MySQL: NEVER block Apache startup on cross-region migrations!
    # Run idempotent migration in background only when AUTO_MIGRATE=true.
    if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
        (php artisan migrate --isolated --force --no-interaction || true) &
    fi
fi

# Link public storage if not present
php artisan storage:link --no-interaction >/dev/null 2>&1 || true

exec apache2-foreground
