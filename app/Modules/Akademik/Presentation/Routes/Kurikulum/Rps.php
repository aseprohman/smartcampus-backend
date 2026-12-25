<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\RpsController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/rps')
    ->name('kurikulum.rps.')
    ->controller(RpsController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.rps.index');

        Route::get('{obeRpId}', 'show')
            ->name('show')
            ->whereNumber('obeRpId')
            ->middleware('permission:akademik.kurikulum.rps.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.rps.store');

        Route::put('{obeRpId}', 'update')
            ->name('update')
            ->whereNumber('obeRpId')
            ->middleware('permission:akademik.kurikulum.rps.update');

        Route::delete('{obeRpId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeRpId')
            ->middleware('permission:akademik.kurikulum.rps.destroy');
    });