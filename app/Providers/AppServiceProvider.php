<?php

namespace App\Providers;

use App\Contracts\MyInvoisGatewayInterface;
use App\Services\MockMyInvoisService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MyInvoisGatewayInterface::class, MockMyInvoisService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
