<?php

namespace App\Providers;

use App\Domain\Notification\Channels\MailAppointmentNotifier;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Unico ponto de acoplamento entre o dominio e o canal de notificacao
        // concreto - trocar e-mail por SMS/WhatsApp e so trocar este binding.
        $this->app->bind(AppointmentNotifier::class, MailAppointmentNotifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // API enxuta: o corpo da resposta e o proprio recurso, sem o
        // envelope {"data": ...} padrao do Laravel.
        JsonResource::withoutWrapping();
    }
}
