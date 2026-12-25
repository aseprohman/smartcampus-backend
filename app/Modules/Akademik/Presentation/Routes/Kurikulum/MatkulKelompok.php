<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MatkulKelompokController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/matkul-kelompok')
    ->name('kurikulum.matkul-kelompok.')
    ->controller(MatkulKelompokController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.matkul_kelompok.index');

        Route::get('{mMatkulKelompokId}', 'show')
            ->name('show')
            ->whereNumber('mMatkulKelompokId')
            ->middleware('permission:akademik.kurikulum.matkul_kelompok.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.matkul_kelompok.store');

        Route::put('{mMatkulKelompokId}', 'update')
            ->name('update')
            ->whereNumber('mMatkulKelompokId')
            ->middleware('permission:akademik.kurikulum.matkul_kelompok.update');

        Route::delete('{mMatkulKelompokId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mMatkulKelompokId')
            ->middleware('permission:akademik.kurikulum.matkul_kelompok.destroy');
    });