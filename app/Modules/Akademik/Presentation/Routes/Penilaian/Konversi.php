<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\KonversiController;
use Illuminate\Support\Facades\Route;

Route::prefix('penilaian/konversi')
    ->name('penilaian.konversi.')
    ->controller(KonversiController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.penilaian.konversi.index');

        Route::get('{mahasiswaKonversiId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaKonversiId')
            ->middleware('permission:akademik.penilaian.konversi.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.penilaian.konversi.store');

        Route::put('{mahasiswaKonversiId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaKonversiId')
            ->middleware('permission:akademik.penilaian.konversi.update');

        Route::delete('{mahasiswaKonversiId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaKonversiId')
            ->middleware('permission:akademik.penilaian.konversi.destroy');
    });