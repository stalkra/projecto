#!/bin/sh
set -eu

cd /var/www/html

export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
export DB_DATABASE="${DB_DATABASE:-/var/www/html/storage/database.sqlite}"

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Reuse a generated key across restarts when APP_KEY is not provided.
if [ -z "${APP_KEY:-}" ]; then
    KEY_FILE="storage/app/.app-key"

    if [ -f "$KEY_FILE" ]; then
        APP_KEY="$(cat "$KEY_FILE")"
    else
        APP_KEY="$(php artisan key:generate --show --no-interaction)"
        printf '%s' "$APP_KEY" > "$KEY_FILE"
    fi

    export APP_KEY
fi

FRESH_DATABASE=0

if [ ! -f storage/database.sqlite ]; then
    FRESH_DATABASE=1
fi

touch storage/database.sqlite

php artisan config:clear --no-interaction
php artisan migrate --force --no-interaction

USER_COUNT="$(php -r '$pdo = new PDO("sqlite:".getenv("DB_DATABASE")); echo (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();' 2>/dev/null || echo 0)"

if [ "$FRESH_DATABASE" = "1" ] || [ "$USER_COUNT" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
