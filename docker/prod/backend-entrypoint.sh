#!/bin/sh
set -e

# Le cache vanno generate a runtime: dipendono dalle variabili d'ambiente del container.
php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

exec "$@"
