<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\KelasDosenController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/kelas-dosen')
    ->name('jadwal.kelas-dosen.')
    ->controller(KelasDosenController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.kelas_dosen.index');

        Route::get('{jadwalKelasDosenId}', 'show')
            ->name('show')
            ->whereNumber('jadwalKelasDosenId')
            ->middleware('permission:akademik.jadwal.kelas_dosen.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.kelas_dosen.store');

        Route::put('{jadwalKelasDosenId}', 'update')
            ->name('update')
            ->whereNumber('jadwalKelasDosenId')
            ->middleware('permission:akademik.jadwal.kelas_dosen.update');

        Route::delete('{jadwalKelasDosenId}', 'destroy')
            ->name('destroy')
            ->whereNumber('jadwalKelasDosenId')
            ->middleware('permission:akademik.jadwal.kelas_dosen.destroy');
    });