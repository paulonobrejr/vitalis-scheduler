#!/bin/sh
set -e

# APP_KEY tambem e usada para criptografar o CPF em repouso (cast
# `encrypted` em Patient) - sem ela, qualquer leitura/escrita de paciente
# lanca MissingAppKeyException. Gera uma na primeira subida se o .env
# ainda nao tiver uma, para o "docker compose up" continuar funcionando
# sem passo manual extra.
if [ -z "$APP_KEY" ]; then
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
fi

exec "$@"
