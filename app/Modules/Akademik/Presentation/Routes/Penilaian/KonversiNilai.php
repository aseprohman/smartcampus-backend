<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\KonversiNilaiController;
use Illuminate\Support\Facades\Route;

Route::prefix('penilaian/{mahasiswaKonversiId}/konversi-nilai')
    ->name('penilaian.konversi-nilai.')
    ->whereNumber('mahasiswaKonversiId')
    ->controller(KonversiNilaiController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.penilaian.konversi_nilai.index');

        Route::get('{mahasiswaKonversiNilaiId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaKonversiNilaiId')
            ->middleware('permission:akademik.penilaian.konversi_nilai.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.penilaian.konversi_nilai.store');

        Route::put('{mahasiswaKonversiNilaiId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaKonversiNilaiId')
            ->middleware('permission:akademik.penilaian.konversi_nilai.update');

        Route::delete('{mahasiswaKonversiNilaiId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaKonversiNilaiId')
            ->middleware('permission:akademik.penilaian.konversi_nilai.destroy');
    });