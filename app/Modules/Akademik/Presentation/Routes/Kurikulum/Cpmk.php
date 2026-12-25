<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\CpmkController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/cpmk')
    ->name('kurikulum.cpmk.')
    ->controller(CpmkController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.cpmk.index');

        Route::get('{obeCpmkId}', 'show')
            ->name('show')
            ->whereNumber('obeCpmkId')
            ->middleware('permission:akademik.kurikulum.cpmk.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.cpmk.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.cpmk.bulk');

        Route::put('{obeCpmkId}', 'update')
            ->name('update')
            ->whereNumber('obeCpmkId')
            ->middleware('permission:akademik.kurikulum.cpmk.update');

        Route::delete('{obeCpmkId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeCpmkId')
            ->middleware('permission:akademik.kurikulum.cpmk.destroy');
    });