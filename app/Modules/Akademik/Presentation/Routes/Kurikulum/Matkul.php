<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MatkulController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/matkul')
    ->name('kurikulum.matkul.')
    ->controller(MatkulController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.matkul.index');

        Route::get('{mMatkulId}', 'show')
            ->name('show')
            ->whereNumber('mMatkulId')
            ->middleware('permission:akademik.kurikulum.matkul.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.matkul.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.matkul.bulk');

        Route::put('{mMatkulId}', 'update')
            ->name('update')
            ->whereNumber('mMatkulId')
            ->middleware('permission:akademik.kurikulum.matkul.update');

        Route::delete('{mMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mMatkulId')
            ->middleware('permission:akademik.kurikulum.matkul.destroy');
    });