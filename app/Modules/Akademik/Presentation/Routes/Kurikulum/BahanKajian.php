<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\BahanKajianController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{mKurikulumId}/bahan-kajian')
    ->name('kurikulum.bahan-kajian.')
    ->whereNumber('mKurikulumId')
    ->controller(BahanKajianController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.bahan_kajian.index');

        Route::get('{obeBahanKajianId}', 'show')
            ->name('show')
            ->whereNumber('obeBahanKajianId')
            ->middleware('permission:akademik.kurikulum.bahan_kajian.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.bahan_kajian.store');

        Route::put('{obeBahanKajianId}', 'update')
            ->name('update')
            ->whereNumber('obeBahanKajianId')
            ->middleware('permission:akademik.kurikulum.bahan_kajian.update');

        Route::delete('{obeBahanKajianId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeBahanKajianId')
            ->middleware('permission:akademik.kurikulum.bahan_kajian.destroy');
    });