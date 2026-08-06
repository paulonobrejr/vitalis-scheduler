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
        $this->app->bind(AppointmentNotifier::class, MailAppointmentNotifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
