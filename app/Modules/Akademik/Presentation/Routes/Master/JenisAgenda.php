<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\JenisAgendaController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/jenis-agenda')
    ->name('master.jenis-agenda.')
    ->controller(JenisAgendaController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.jenis_agenda.index');

        Route::get('{mAgendaAkademikId}', 'show')
            ->name('show')
            ->whereNumber('mAgendaAkademikId')
            ->middleware('permission:akademik.master.jenis_agenda.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.jenis_agenda.store');

        Route::put('{mAgendaAkademikId}', 'update')
            ->name('update')
            ->whereNumber('mAgendaAkademikId')
            ->middleware('permission:akademik.master.jenis_agenda.update');

        Route::delete('{mAgendaAkademikId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mAgendaAkademikId')
            ->middleware('permission:akademik.master.jenis_agenda.destroy');
    });