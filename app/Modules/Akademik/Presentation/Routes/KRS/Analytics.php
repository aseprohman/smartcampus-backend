<?php

use App\Modules\Akademik\Presentation\Http\Controllers\KRS\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::prefix('krs')
    ->name('krs.')
    ->controller(AnalyticsController::class)
    ->group(function (): void {
        Route::get('monitoring', 'monitoring')
            ->name('monitoring')
            ->middleware('permission:akademik.krs.monitoring');
        Route::get('kontrak-mahasiswa', 'kontrakMahasiswa')
            ->name('kontrak-mahasiswa')
            ->middleware('permission:akademik.krs.kontrak_mahasiswa');
        Route::get('resume', 'resume')
            ->name('resume')
            ->middleware('permission:akademik.krs.resume');
    });
