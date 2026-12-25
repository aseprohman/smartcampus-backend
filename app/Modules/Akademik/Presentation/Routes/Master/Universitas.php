<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\UniversitasController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/universitas')
    ->name('master.universitas.')
    ->controller(UniversitasController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.universitas.index');

        Route::get('{mPerguruanTinggiId}', 'show')
            ->name('show')
            ->whereNumber('mPerguruanTinggiId')
            ->middleware('permission:akademik.master.universitas.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.universitas.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.master.universitas.bulk');

        Route::put('{mPerguruanTinggiId}', 'update')
            ->name('update')
            ->whereNumber('mPerguruanTinggiId')
            ->middleware('permission:akademik.master.universitas.update');

        Route::delete('{mPerguruanTinggiId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mPerguruanTinggiId')
            ->middleware('permission:akademik.master.universitas.destroy');
    });