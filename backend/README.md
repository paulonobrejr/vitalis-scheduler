# Vitalis Scheduler — Backend

REST API in Laravel 13 (PHP 8.4) responsible for the appointment scheduling
business rules. For a project overview, full architecture and instructions to
run via Docker, see the [root README](../README.md).

## Running standalone (without Docker)

Prerequisites: PHP 8.2+, Composer, local PostgreSQL, local Redis.

```bash
cp .env.example .env
# edit DB_HOST, REDIS_HOST and MAIL_HOST in .env to 127.0.0.1
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# in another terminal, to process queued notifications:
php artisan queue:work
```

## Useful commands

```bash
php artisan test              # test suite (Pest)
./vendor/bin/pint             # code formatting
./vendor/bin/phpstan analyse  # static analysis (Larastan)
```

## Relevant structure

```
app/Domain/         business rules (Actions, Enums, domain exceptions)
app/Http/           controllers, form requests, resources (HTTP layer)
app/Models/         Eloquent models
app/Observers/       automatic audit trail
app/Policies/       authorization (who can see/move what)
tests/               Pest — Feature and Concurrency
```

Business rule details, architecture decisions (ADRs) and test coverage are
documented in the [root README](../README.md).
