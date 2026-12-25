<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MetodePembelajaranController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/metode-pembelajaran')
    ->name('kurikulum.metode-pembelajaran.')
    ->controller(MetodePembelajaranController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.metode_pembelajaran.index');

        Route::get('{obeMetodePembelajaranId}', 'show')
            ->name('show')
            ->whereNumber('obeMetodePembelajaranId')
            ->middleware('permission:akademik.kurikulum.metode_pembelajaran.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.metode_pembelajaran.store');

        Route::put('{obeMetodePembelajaranId}', 'update')
            ->name('update')
            ->whereNumber('obeMetodePembelajaranId')
            ->middleware('permission:akademik.kurikulum.metode_pembelajaran.update');

        Route::delete('{obeMetodePembelajaranId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeMetodePembelajaranId')
            ->middleware('permission:akademik.kurikulum.metode_pembelajaran.destroy');
    });