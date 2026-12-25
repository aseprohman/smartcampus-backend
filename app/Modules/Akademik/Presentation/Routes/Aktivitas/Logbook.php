<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Aktivitas\LogbookController;
use Illuminate\Support\Facades\Route;

Route::prefix('aktivitas/logbook')
    ->name('aktivitas.logbook.')
    ->controller(LogbookController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.aktivitas.logbook.index');

        Route::get('{mahasiswaAktivitasLogbookId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaAktivitasLogbookId')
            ->middleware('permission:akademik.aktivitas.logbook.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.aktivitas.logbook.store');

        Route::put('{mahasiswaAktivitasLogbookId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaAktivitasLogbookId')
            ->middleware('permission:akademik.aktivitas.logbook.update');

        Route::delete('{mahasiswaAktivitasLogbookId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaAktivitasLogbookId')
            ->middleware('permission:akademik.aktivitas.logbook.destroy');
    });
