<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/analytics')
    ->name('kurikulum.analytics.')
    ->controller(AnalyticsController::class)
    ->group(function (): void {
        Route::get('overview', 'overview')
            ->name('overview')
            ->middleware('permission:akademik.kurikulum.summary_obe');
    });
