<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\TranskripController;
use Illuminate\Support\Facades\Route;

Route::prefix('penilaian/transkrip')
    ->name('penilaian.transkrip.')
    ->controller(TranskripController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.penilaian.transkrip.index');

        Route::get('{studiTranskripId}', 'show')
            ->name('show')
            ->whereNumber('studiTranskripId')
            ->middleware('permission:akademik.penilaian.transkrip.show');

        Route::put('{studiTranskripId}', 'update')
            ->name('update')
            ->whereNumber('studiTranskripId')
            ->middleware('permission:akademik.penilaian.transkrip.update');
    });