<?php

namespace App\Providers;

use App\Contracts\MyInvoisGatewayInterface;
use App\Models\EinvoiceRequest;
use App\Services\MockMyInvoisService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as IlluminateView;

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
        View::composer(['layouts.admin', 'partials.module-tabs'], function (IlluminateView $view): void {
            $pendingCount = Auth::check()
                ? EinvoiceRequest::where('status', 'PENDING')->count()
                : 0;

            $view->with('pendingBuyerClaimsCount', $pendingCount);
        });
    }
}
