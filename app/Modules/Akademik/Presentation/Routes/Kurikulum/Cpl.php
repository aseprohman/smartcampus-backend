<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\CplController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{mKurikulumId}/cpl')
    ->name('kurikulum.cpl.')
    ->whereNumber('mKurikulumId')
    ->controller(CplController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.cpl.index');

        Route::get('{obeCplId}', 'show')
            ->name('show')
            ->whereNumber('obeCplId')
            ->middleware('permission:akademik.kurikulum.cpl.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.cpl.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.cpl.bulk');

        Route::put('{obeCplId}', 'update')
            ->name('update')
            ->whereNumber('obeCplId')
            ->middleware('permission:akademik.kurikulum.cpl.update');

        Route::delete('{obeCplId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeCplId')
            ->middleware('permission:akademik.kurikulum.cpl.destroy');
    });