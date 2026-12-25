<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\KelasController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/kelas')
    ->name('jadwal.kelas.')
    ->controller(KelasController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.kelas.index');

        Route::get('widget', 'widget')
            ->name('widget')
            ->middleware('permission:akademik.jadwal.kelas.widget');

        Route::get('{jadwalKelasMatkulId}', 'show')
            ->name('show')
            ->whereNumber('jadwalKelasMatkulId')
            ->middleware('permission:akademik.jadwal.kelas.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.kelas.store');

        Route::put('{jadwalKelasMatkulId}', 'update')
            ->name('update')
            ->whereNumber('jadwalKelasMatkulId')
            ->middleware('permission:akademik.jadwal.kelas.update');

        Route::delete('{jadwalKelasMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('jadwalKelasMatkulId')
            ->middleware('permission:akademik.jadwal.kelas.destroy');
    });
