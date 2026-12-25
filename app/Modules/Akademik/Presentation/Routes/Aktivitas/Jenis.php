<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\JenisController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/jenis')
    ->name('aktivitas.jenis.')
    ->controller(JenisController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.jenis.index');

        Route::get('{mJenisAktivitaId}', 'show')
            ->name('show')
            ->whereNumber('mJenisAktivitaId')
            ->middleware('permission:akademik.aktivitas.jenis.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.jenis.store');

        Route::put('{mJenisAktivitaId}', 'update')
            ->name('update')
            ->whereNumber('mJenisAktivitaId')
            ->middleware('permission:akademik.aktivitas.jenis.update');
    });
