<?php

namespace App\Providers;

use App\Modules\IAM\Application\Services\WebMonitoringAccessService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $monitoringAccess = new WebMonitoringAccessService;

        config([
            'horizon.middleware' => $monitoringAccess->middlewareForPackage('horizon'),
            'pulse.middleware' => $monitoringAccess->middlewareForPackage('pulse'),
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->booted(function (): void {
            Gate::define('viewHorizon', function (mixed $user = null): bool {
                return app(WebMonitoringAccessService::class)->canAccessPackage('horizon', $user);
            });

            Gate::define('viewPulse', function (mixed $user = null): bool {
                return app(WebMonitoringAccessService::class)->canAccessPackage('pulse', $user);
            });
        });
    }
}
