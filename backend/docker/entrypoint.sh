#!/bin/sh
set -e

if ! grep -q '^APP_KEY=.\+' .env 2>/dev/null; then
    php artisan key:generate --force
fi

until php artisan db:show > /dev/null 2>&1; do
    echo "Aguardando o banco de dados ficar disponivel..."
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
