<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\DokumentasiController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/logbook/{mahasiswaAktivitasLogbookId}/dokumentasi')
    ->name('aktivitas.logbook.dokumentasi.')
    ->whereNumber('mahasiswaAktivitasLogbookId')
    ->controller(DokumentasiController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.logbook.dokumentasi.index');

        Route::get('{dokumentasiId}', 'show')
            ->name('show')
            ->whereNumber('dokumentasiId')
            ->middleware('permission:akademik.aktivitas.logbook.dokumentasi.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.logbook.dokumentasi.store');

        Route::put('{dokumentasiId}', 'update')
            ->name('update')
            ->whereNumber('dokumentasiId')
            ->middleware('permission:akademik.aktivitas.logbook.dokumentasi.update');

        Route::delete('{dokumentasiId}', 'destroy')
            ->name('destroy')
            ->whereNumber('dokumentasiId')
            ->middleware('permission:akademik.aktivitas.logbook.dokumentasi.destroy');
    });