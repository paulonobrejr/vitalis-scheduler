# Vitalis Scheduler — Backend

API REST em Laravel 13 (PHP 8.4) responsável pelas regras de negócio do
agendamento de consultas. Para visão geral do projeto, arquitetura completa e
instruções de execução via Docker, veja o [README raiz](../README.md).

## Executando isoladamente (sem Docker)

Pré-requisitos: PHP 8.2+, Composer, PostgreSQL local, Redis local.

```bash
cp .env.example .env
# edite DB_HOST, REDIS_HOST e MAIL_HOST no .env para 127.0.0.1
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# em outro terminal, para processar as notificações em fila:
php artisan queue:work
```

## Comandos úteis

```bash
php artisan test              # suíte de testes (Pest)
./vendor/bin/pint             # formatação de código
./vendor/bin/phpstan analyse  # análise estática (Larastan)
```

## Estrutura relevante

```
app/Domain/         regras de negócio (Actions, Enums, exceptions de domínio)
app/Http/           controllers, form requests, resources (camada HTTP)
app/Models/         Eloquent models
app/Observers/       trilha de auditoria automática
app/Policies/       autorização (quem pode ver/mover o quê)
tests/               Pest — Feature e Concurrency
```

Detalhes de regras de negócio, decisões de arquitetura (ADRs) e cobertura de
testes estão documentados no [README raiz](../README.md).
