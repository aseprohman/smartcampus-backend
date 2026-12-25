<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/mahasiswa')
    ->name('aktivitas.mahasiswa.')
    ->controller(MahasiswaController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.mahasiswa.index');

        Route::get('{mahasiswaAktivitaId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaAktivitaId')
            ->middleware('permission:akademik.aktivitas.mahasiswa.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.mahasiswa.store');

        Route::put('{mahasiswaAktivitaId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaAktivitaId')
            ->middleware('permission:akademik.aktivitas.mahasiswa.update');

        Route::delete('{mahasiswaAktivitaId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaAktivitaId')
            ->middleware('permission:akademik.aktivitas.mahasiswa.destroy');
    });
