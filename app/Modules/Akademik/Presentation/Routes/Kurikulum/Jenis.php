<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\JenisController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/jenis')
    ->name('kurikulum.jenis.')
    ->controller(JenisController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.jenis.index');

        Route::get('{mKurikulumJeniId}', 'show')
            ->name('show')
            ->whereNumber('mKurikulumJeniId')
            ->middleware('permission:akademik.kurikulum.jenis.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.jenis.store');

        Route::put('{mKurikulumJeniId}', 'update')
            ->name('update')
            ->whereNumber('mKurikulumJeniId')
            ->middleware('permission:akademik.kurikulum.jenis.update');

        Route::delete('{mKurikulumJeniId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mKurikulumJeniId')
            ->middleware('permission:akademik.kurikulum.jenis.destroy');
    });