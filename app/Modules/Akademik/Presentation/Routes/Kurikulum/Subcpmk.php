<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\SubcpmkController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/subcpmk')
    ->name('kurikulum.subcpmk.')
    ->controller(SubcpmkController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.subcpmk.index');

        Route::get('{obeSubCpmkId}', 'show')
            ->name('show')
            ->whereNumber('obeSubCpmkId')
            ->middleware('permission:akademik.kurikulum.subcpmk.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.subcpmk.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.subcpmk.bulk');

        Route::put('{obeSubCpmkId}', 'update')
            ->name('update')
            ->whereNumber('obeSubCpmkId')
            ->middleware('permission:akademik.kurikulum.subcpmk.update');

        Route::delete('{obeSubCpmkId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeSubCpmkId')
            ->middleware('permission:akademik.kurikulum.subcpmk.destroy');
    });
