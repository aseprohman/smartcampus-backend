<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\KategoriObeController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/kategori-obe')
    ->name('kurikulum.kategori-obe.')
    ->controller(KategoriObeController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.kategori_obe.index');

        Route::get('{obeKategoriId}', 'show')
            ->name('show')
            ->whereNumber('obeKategoriId')
            ->middleware('permission:akademik.kurikulum.kategori_obe.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.kategori_obe.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.kategori_obe.bulk');

        Route::put('{obeKategoriId}', 'update')
            ->name('update')
            ->whereNumber('obeKategoriId')
            ->middleware('permission:akademik.kurikulum.kategori_obe.update');

        Route::delete('{obeKategoriId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeKategoriId')
            ->middleware('permission:akademik.kurikulum.kategori_obe.destroy');
    });