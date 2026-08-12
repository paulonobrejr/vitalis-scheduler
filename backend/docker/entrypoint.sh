#!/bin/sh
set -e

# O volume bind-mount de ./backend sobrescreve o chown feito em build-time no
# Dockerfile, e comandos rodados como root (ex: docker compose exec app ...)
# deixam arquivos em storage/bootstrap-cache com dono root — PHP-FPM roda como
# www-data e passa a falhar ao gravar log/cache. Reforcar a cada start evita
# que isso volte a mascarar excecoes reais como 500 opaco.
chown -R www-data:www-data storage bootstrap/cache

# APP_KEY tambem e usada para criptografar o CPF em repouso (cast `encrypted`
# em Patient) - sem ela, qualquer leitura/escrita de paciente lanca
# MissingAppKeyException. Gera uma na primeira subida se o .env ainda nao
# tiver uma, para o "docker compose up" continuar funcionando sem passo
# manual extra.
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
