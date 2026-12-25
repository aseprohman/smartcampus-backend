<?php

use App\Modules\Akademik\Presentation\Http\Controllers\KRS\MatkulController;
use Illuminate\Support\Facades\Route;

Route::prefix('krs/{krsMahasiswaId}/matkul')
    ->name('krs.matkul.')
    ->whereNumber('krsMahasiswaId')
    ->controller(MatkulController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.krs.matkul.index');

        Route::get('{krsMahasiswaMatkulId}', 'show')
            ->name('show')
            ->whereNumber('krsMahasiswaMatkulId')
            ->middleware('permission:akademik.krs.matkul.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.krs.matkul.store');

        Route::put('{krsMahasiswaMatkulId}', 'update')
            ->name('update')
            ->whereNumber('krsMahasiswaMatkulId')
            ->middleware('permission:akademik.krs.matkul.update');

        Route::delete('{krsMahasiswaMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('krsMahasiswaMatkulId')
            ->middleware('permission:akademik.krs.matkul.destroy');

        Route::post('{krsMahasiswaMatkulId}/approve', 'approve')
            ->name('approve')
            ->whereNumber('krsMahasiswaMatkulId')
            ->middleware('permission:akademik.krs.matkul.approve');

        Route::post('{krsMahasiswaMatkulId}/reject', 'reject')
            ->name('reject')
            ->whereNumber('krsMahasiswaMatkulId')
            ->middleware('permission:akademik.krs.matkul.reject');
    });