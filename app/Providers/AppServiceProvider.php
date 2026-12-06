<?php

namespace App\Providers;

use App\Services\ServiceStatusService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(ServiceStatusService $serviceStatus): void
    {
        View::composer(['layouts.app', 'welcome'], function ($view) use ($serviceStatus): void {
            $view->with('registrationEnabled', $serviceStatus->isRegistrationEnabled());
        });
    }
}
