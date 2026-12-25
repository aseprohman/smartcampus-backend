<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\ProdiController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/prodi')
    ->name('master.prodi.')
    ->controller(ProdiController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.prodi.index');

        Route::get('{mProdiAllId}', 'show')
            ->name('show')
            ->whereNumber('mProdiAllId')
            ->middleware('permission:akademik.master.prodi.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.prodi.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.master.prodi.bulk');

        Route::put('{mProdiAllId}', 'update')
            ->name('update')
            ->whereNumber('mProdiAllId')
            ->middleware('permission:akademik.master.prodi.update');

        Route::delete('{mProdiAllId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mProdiAllId')
            ->middleware('permission:akademik.master.prodi.destroy');
    });