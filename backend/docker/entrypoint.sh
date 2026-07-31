#!/bin/sh
set -e

until php artisan db:show > /dev/null 2>&1; do
    echo "Aguardando o banco de dados ficar disponivel..."
    sleep 2
done

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force

    if [ "$SEED_DEMO_DATA" = "true" ]; then
        php artisan db:seed --force
    fi
fi

exec "$@"
