<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\PembimbingController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/{mahasiswaAktivitaId}/pembimbing')
    ->name('aktivitas.pembimbing.')
    ->whereNumber('mahasiswaAktivitaId')
    ->controller(PembimbingController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.pembimbing.index');

        Route::get('{mahasiswaAktivitasPembimbingId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaAktivitasPembimbingId')
            ->middleware('permission:akademik.aktivitas.pembimbing.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.pembimbing.store');

        Route::put('{mahasiswaAktivitasPembimbingId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaAktivitasPembimbingId')
            ->middleware('permission:akademik.aktivitas.pembimbing.update');

        Route::delete('{mahasiswaAktivitasPembimbingId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaAktivitasPembimbingId')
            ->middleware('permission:akademik.aktivitas.pembimbing.destroy');
    });
