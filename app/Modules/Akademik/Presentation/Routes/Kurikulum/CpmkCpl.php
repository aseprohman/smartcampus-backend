<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\CpmkCplController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/cpmk-cpl')
    ->name('kurikulum.cpmk-cpl.')
    ->controller(CpmkCplController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.index');

        Route::get('tree-cpl/{mKurikulumId}', 'treeCPL')
            ->name('tree-cpl')
            ->whereNumber('mKurikulumId')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.index');

        Route::get('{obeCpmkCplId}', 'show')
            ->name('show')
            ->whereNumber('obeCpmkCplId')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.bulk');

        Route::put('{obeCpmkCplId}', 'update')
            ->name('update')
            ->whereNumber('obeCpmkCplId')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.update');

        Route::delete('{obeCpmkCplId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeCpmkCplId')
            ->middleware('permission:akademik.kurikulum.cpmk_cpl.destroy');
    });
