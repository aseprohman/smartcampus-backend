<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\NilaiMatkulController;
use Illuminate\Support\Facades\Route;

Route::prefix('penilaian/nilai-matkul')
    ->name('penilaian.nilai-matkul.')
    ->controller(NilaiMatkulController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.penilaian.nilai_matkul.index');

        Route::get('{mahasiswaNilaiMatkulId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaNilaiMatkulId')
            ->middleware('permission:akademik.penilaian.nilai_matkul.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.penilaian.nilai_matkul.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.penilaian.nilai_matkul.bulk');

        Route::put('{mahasiswaNilaiMatkulId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaNilaiMatkulId')
            ->middleware('permission:akademik.penilaian.nilai_matkul.update');

        Route::delete('{mahasiswaNilaiMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaNilaiMatkulId')
            ->middleware('permission:akademik.penilaian.nilai_matkul.destroy');
    });