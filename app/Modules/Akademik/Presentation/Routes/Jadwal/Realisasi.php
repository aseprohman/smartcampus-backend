<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\RealisasiController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/realisasi')
    ->name('jadwal.realisasi.')
    ->controller(RealisasiController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.realisasi.index');

        Route::get('{jadwalKelasMatkulRealisasiId}', 'show')
            ->name('show')
            ->whereNumber('jadwalKelasMatkulRealisasiId')
            ->middleware('permission:akademik.jadwal.realisasi.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.realisasi.store');

        Route::put('{jadwalKelasMatkulRealisasiId}', 'update')
            ->name('update')
            ->whereNumber('jadwalKelasMatkulRealisasiId')
            ->middleware('permission:akademik.jadwal.realisasi.update');

        Route::delete('{jadwalKelasMatkulRealisasiId}', 'destroy')
            ->name('destroy')
            ->whereNumber('jadwalKelasMatkulRealisasiId')
            ->middleware('permission:akademik.jadwal.realisasi.destroy');
    });