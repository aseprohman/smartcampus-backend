<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Dosen\PengampuController;
use Illuminate\Support\Facades\Route;

Route::prefix('dosen/pengampu')
    ->name('dosen.pengampu.')
    ->controller(PengampuController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.dosen.pengampu.index');

        Route::get('{dosenMatkulId}', 'show')
            ->name('show')
            ->whereNumber('dosenMatkulId')
            ->middleware('permission:akademik.dosen.pengampu.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.dosen.pengampu.store');

        Route::put('{dosenMatkulId}', 'update')
            ->name('update')
            ->whereNumber('dosenMatkulId')
            ->middleware('permission:akademik.dosen.pengampu.update');

        Route::delete('{dosenMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('dosenMatkulId')
            ->middleware('permission:akademik.dosen.pengampu.destroy');
    });