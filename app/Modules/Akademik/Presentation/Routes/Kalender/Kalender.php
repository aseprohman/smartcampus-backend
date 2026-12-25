<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kalender\AgendaAkademikController;
use App\Modules\Akademik\Presentation\Http\Controllers\Kalender\KalenderAkademikController;
use App\Modules\Akademik\Presentation\Http\Controllers\Kalender\KategoriAgendaController;
use Illuminate\Support\Facades\Route;

Route::prefix('kalender')->name('kalender.')->group(function (): void {
    Route::get('kategori-agenda', [KategoriAgendaController::class, 'index'])
        ->name('kategori-agenda.index')
        ->middleware('permission:akademik.kalender.kategori_agenda.index');

    Route::prefix('agenda-akademik')->name('agenda-akademik.')->controller(AgendaAkademikController::class)->group(function (): void {
        Route::get('/', 'index')->name('index')->middleware('permission:akademik.kalender.agenda_akademik.index');
        Route::get('{mAgendaAkademikId}', 'show')->whereNumber('mAgendaAkademikId')->name('show')->middleware('permission:akademik.kalender.agenda_akademik.show');
        Route::post('/', 'store')->name('store')->middleware('permission:akademik.kalender.agenda_akademik.store');
        Route::put('{mAgendaAkademikId}', 'update')->whereNumber('mAgendaAkademikId')->name('update')->middleware('permission:akademik.kalender.agenda_akademik.update');
        Route::delete('{mAgendaAkademikId}', 'destroy')->whereNumber('mAgendaAkademikId')->name('destroy')->middleware('permission:akademik.kalender.agenda_akademik.destroy');
    });

    Route::prefix('kalender-akademik')->name('kalender-akademik.')->controller(KalenderAkademikController::class)->group(function (): void {
        Route::get('/', 'index')->name('index')->middleware('permission:akademik.kalender.kalender_akademik.index');
        Route::get('{kalenderAkademikId}', 'show')->whereNumber('kalenderAkademikId')->name('show')->middleware('permission:akademik.kalender.kalender_akademik.show');
        Route::post('/', 'store')->name('store')->middleware('permission:akademik.kalender.kalender_akademik.store');
        Route::put('{kalenderAkademikId}', 'update')->whereNumber('kalenderAkademikId')->name('update')->middleware('permission:akademik.kalender.kalender_akademik.update');
        Route::delete('{kalenderAkademikId}', 'destroy')->whereNumber('kalenderAkademikId')->name('destroy')->middleware('permission:akademik.kalender.kalender_akademik.destroy');
    });
});
