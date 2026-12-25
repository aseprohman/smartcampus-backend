<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MasterKurikulumController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/master-kurikulum')
    ->name('kurikulum.master-kurikulum.')
    ->controller(MasterKurikulumController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.master_kurikulum.index');

        Route::get('{mKurikulumId}', 'show')
            ->name('show')
            ->whereNumber('mKurikulumId')
            ->middleware('permission:akademik.kurikulum.master_kurikulum.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.master_kurikulum.store');

        Route::put('{mKurikulumId}', 'update')
            ->name('update')
            ->whereNumber('mKurikulumId')
            ->middleware('permission:akademik.kurikulum.master_kurikulum.update');

        Route::delete('{mKurikulumId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mKurikulumId')
            ->middleware('permission:akademik.kurikulum.master_kurikulum.destroy');
    });