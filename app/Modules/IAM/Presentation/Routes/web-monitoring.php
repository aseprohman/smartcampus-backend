<?php

use App\Modules\IAM\Presentation\Http\Controllers\Web\MonitoringDashboardController;
use App\Modules\IAM\Presentation\Http\Controllers\Web\SentryStatusController;
use App\Modules\IAM\Presentation\Http\Controllers\Web\UptimeKumaStatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('iam/admin')
    ->name('iam.web.admin.')
    ->middleware(['auth:web', 'iam.active:web', 'iam.web.superuser'])
    ->group(function (): void {
        Route::get('/', [MonitoringDashboardController::class, 'index'])->name('dashboard');
        Route::get('/sentry', [SentryStatusController::class, 'show'])->name('sentry');
        Route::post('/sentry/test-event', [SentryStatusController::class, 'testEvent'])->name('sentry.test-event');
        Route::get('/uptime', [UptimeKumaStatusController::class, 'show'])->name('uptime');
    });
