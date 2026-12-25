<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\PersonelController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/{mahasiswaAktivitaId}/personel')
    ->name('aktivitas.personel.')
    ->whereNumber('mahasiswaAktivitaId')
    ->controller(PersonelController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.personel.index');

        Route::get('{mahasiswaAktivitasPersonelId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaAktivitasPersonelId')
            ->middleware('permission:akademik.aktivitas.personel.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.personel.store');

        Route::put('{mahasiswaAktivitasPersonelId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaAktivitasPersonelId')
            ->middleware('permission:akademik.aktivitas.personel.update');

        Route::delete('{mahasiswaAktivitasPersonelId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaAktivitasPersonelId')
            ->middleware('permission:akademik.aktivitas.personel.destroy');
    });
