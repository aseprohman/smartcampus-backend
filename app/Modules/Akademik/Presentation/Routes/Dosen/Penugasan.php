<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Dosen\PenugasanController;
use Illuminate\Support\Facades\Route;

Route::prefix('dosen/penugasan')
    ->name('dosen.penugasan.')
    ->controller(PenugasanController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.dosen.penugasan.index');

        Route::get('{dosenPenugasanId}', 'show')
            ->name('show')
            ->whereNumber('dosenPenugasanId')
            ->middleware('permission:akademik.dosen.penugasan.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.dosen.penugasan.store');

        Route::put('{dosenPenugasanId}', 'update')
            ->name('update')
            ->whereNumber('dosenPenugasanId')
            ->middleware('permission:akademik.dosen.penugasan.update');

        Route::delete('{dosenPenugasanId}', 'destroy')
            ->name('destroy')
            ->whereNumber('dosenPenugasanId')
            ->middleware('permission:akademik.dosen.penugasan.destroy');
    });