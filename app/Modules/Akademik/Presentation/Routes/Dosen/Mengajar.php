<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Dosen\MengajarController;
use Illuminate\Support\Facades\Route;

Route::prefix('dosen/mengajar')
    ->name('dosen.mengajar.')
    ->controller(MengajarController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.dosen.mengajar.index');

        Route::get('{dosenMengajarId}', 'show')
            ->name('show')
            ->whereNumber('dosenMengajarId')
            ->middleware('permission:akademik.dosen.mengajar.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.dosen.mengajar.store');

        Route::put('{dosenMengajarId}', 'update')
            ->name('update')
            ->whereNumber('dosenMengajarId')
            ->middleware('permission:akademik.dosen.mengajar.update');

        Route::delete('{dosenMengajarId}', 'destroy')
            ->name('destroy')
            ->whereNumber('dosenMengajarId')
            ->middleware('permission:akademik.dosen.mengajar.destroy');
    });