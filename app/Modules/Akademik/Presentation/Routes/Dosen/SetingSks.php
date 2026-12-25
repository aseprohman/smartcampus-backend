<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Dosen\SetingSksController;
use Illuminate\Support\Facades\Route;

Route::prefix('dosen/seting-sks')
    ->name('dosen.seting-sks.')
    ->controller(SetingSksController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.dosen.seting_sks.index');

        Route::get('{dosenSetingSkId}', 'show')
            ->name('show')
            ->whereNumber('dosenSetingSkId')
            ->middleware('permission:akademik.dosen.seting_sks.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.dosen.seting_sks.store');

        Route::post('clone', 'clone')
            ->name('clone')
            ->middleware('permission:akademik.dosen.seting_sks.clone');

        Route::put('{dosenSetingSkId}', 'update')
            ->name('update')
            ->whereNumber('dosenSetingSkId')
            ->middleware('permission:akademik.dosen.seting_sks.update');

        Route::delete('{dosenSetingSkId}', 'destroy')
            ->name('destroy')
            ->whereNumber('dosenSetingSkId')
            ->middleware('permission:akademik.dosen.seting_sks.destroy');
    });
