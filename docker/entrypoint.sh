#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"
MODE="${1:-web}"

# Configure Nginx listening port idempotently from template (Render uses PORT=10000, Cloud Run uses PORT=8080)
if [ -f /etc/nginx/http.d/default.conf.template ]; then
    sed "s/__PORT__/${PORT}/g" /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf
elif [ -f /etc/nginx/http.d/default.conf ]; then
    sed -i "s/__PORT__/${PORT}/g" /etc/nginx/http.d/default.conf
fi

# Ensure writable Laravel runtime directories exist
mkdir -p \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Build runtime caches from container environment variables
php artisan config:cache --no-interaction

case "$MODE" in
    web)
        if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ]; then
            php artisan migrate --force --no-interaction
        fi
        if [ -n "${ADMIN_BOOTSTRAP_EMAIL:-}" ] && [ -n "${ADMIN_BOOTSTRAP_PASSWORD:-}" ]; then
            php artisan stic:create-admin --from-env --no-interaction
        fi
        php artisan route:cache --no-interaction
        php artisan view:cache --no-interaction
        chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
        exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
        ;;
    migrate)
        exec php artisan migrate --force --no-interaction
        ;;
    queue)
        exec php artisan queue:work --stop-when-empty --tries=3 --timeout=60 --no-interaction
        ;;
    schedule)
        exec php artisan schedule:run --no-interaction
        ;;
    *)
        exec "$@"
        ;;
esac
