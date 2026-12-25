<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\BatasSksController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{mKurikulumId}/batas-sks')
    ->name('kurikulum.batas-sks.')
    ->whereNumber('mKurikulumId')
    ->controller(BatasSksController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.batas_sks.index');

        Route::get('{mKurikulumBatasSkId}', 'show')
            ->name('show')
            ->whereNumber('mKurikulumBatasSkId')
            ->middleware('permission:akademik.kurikulum.batas_sks.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.batas_sks.store');

        Route::put('{mKurikulumBatasSkId}', 'update')
            ->name('update')
            ->whereNumber('mKurikulumBatasSkId')
            ->middleware('permission:akademik.kurikulum.batas_sks.update');

        Route::delete('{mKurikulumBatasSkId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mKurikulumBatasSkId')
            ->middleware('permission:akademik.kurikulum.batas_sks.destroy');
    });