<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MatkulKategoriController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/matkul-kategori')
    ->name('kurikulum.matkul-kategori.')
    ->controller(MatkulKategoriController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.matkul_kategori.index');

        Route::get('{mMatkulSifatId}', 'show')
            ->name('show')
            ->whereNumber('mMatkulSifatId')
            ->middleware('permission:akademik.kurikulum.matkul_kategori.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.matkul_kategori.store');

        Route::put('{mMatkulSifatId}', 'update')
            ->name('update')
            ->whereNumber('mMatkulSifatId')
            ->middleware('permission:akademik.kurikulum.matkul_kategori.update');

        Route::delete('{mMatkulSifatId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mMatkulSifatId')
            ->middleware('permission:akademik.kurikulum.matkul_kategori.destroy');
    });