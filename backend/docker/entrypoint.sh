#!/bin/sh
set -e

# The ./backend bind-mount volume overwrites the build-time chown done in
# the Dockerfile, and commands run as root (e.g. docker compose exec app ...)
# leave files in storage/bootstrap-cache owned by root — PHP-FPM runs as
# www-data and starts failing to write logs/cache. Reapplying it on every
# start prevents that from masking real exceptions as an opaque 500 again.
chown -R www-data:www-data storage bootstrap/cache

# APP_KEY is also used to encrypt the CPF at rest (`encrypted` cast on
# Patient) - without it, any patient read/write throws
# MissingAppKeyException. Generates one on first startup if .env doesn't
# have one yet, so "docker compose up" keeps working with no extra manual
# step.
if ! grep -q '^APP_KEY=.\+' .env 2>/dev/null; then
    php artisan key:generate --force
fi

until php artisan db:show > /dev/null 2>&1; do
    echo "Waiting for the database to become available..."
    sleep 2
done

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force

    if [ "$SEED_DEMO_DATA" = "true" ]; then
        php artisan db:seed --force
    fi

    set -a
    . ./.env
    set +a

    php -r '
        $pdo = new PDO(
            "pgsql:host=" . getenv("DB_HOST") . ";port=" . getenv("DB_PORT") . ";dbname=" . getenv("DB_DATABASE"),
            getenv("DB_USERNAME"),
            getenv("DB_PASSWORD")
        );
        $exists = $pdo->query("SELECT 1 FROM pg_database WHERE datname = '"'"'vitalis_testing'"'"'")->fetchColumn();
        if (!$exists) {
            $pdo->exec("CREATE DATABASE vitalis_testing OWNER " . getenv("DB_USERNAME"));
        }
    '
fi

exec "$@"
