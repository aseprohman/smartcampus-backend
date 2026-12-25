<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\LaporanController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/{mahasiswaAktivitaId}/laporan')
    ->name('aktivitas.laporan.')
    ->whereNumber('mahasiswaAktivitaId')
    ->controller(LaporanController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.laporan.index');

        Route::get('{mahasiswaAktivitasLaporanId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaAktivitasLaporanId')
            ->middleware('permission:akademik.aktivitas.laporan.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.laporan.store');

        Route::put('{mahasiswaAktivitasLaporanId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaAktivitasLaporanId')
            ->middleware('permission:akademik.aktivitas.laporan.update');

        Route::delete('{mahasiswaAktivitasLaporanId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaAktivitasLaporanId')
            ->middleware('permission:akademik.aktivitas.laporan.destroy');
    });
