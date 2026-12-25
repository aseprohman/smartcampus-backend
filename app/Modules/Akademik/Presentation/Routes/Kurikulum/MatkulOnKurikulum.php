<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\MatkulOnKurikulumController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{mKurikulumId}/matkul-on-kurikulum')
    ->name('kurikulum.matkul-on-kurikulum.')
    ->whereNumber('mKurikulumId')
    ->controller(MatkulOnKurikulumController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.matkul_on_kurikulum.index');

        Route::get('{mKurikulumMatkulId}', 'show')
            ->name('show')
            ->whereNumber('mKurikulumMatkulId')
            ->middleware('permission:akademik.kurikulum.matkul_on_kurikulum.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.matkul_on_kurikulum.store');

        Route::put('{mKurikulumMatkulId}', 'update')
            ->name('update')
            ->whereNumber('mKurikulumMatkulId')
            ->middleware('permission:akademik.kurikulum.matkul_on_kurikulum.update');

        Route::delete('{mKurikulumMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mKurikulumMatkulId')
            ->middleware('permission:akademik.kurikulum.matkul_on_kurikulum.destroy');
    });