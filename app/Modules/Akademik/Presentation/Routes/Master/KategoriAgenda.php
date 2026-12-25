<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\KategoriAgendaController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/kategori-agenda')
    ->name('master.kategori-agenda.')
    ->controller(KategoriAgendaController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.kategori_agenda.index');

        Route::get('{mKategoriAgendaId}', 'show')
            ->name('show')
            ->whereNumber('mKategoriAgendaId')
            ->middleware('permission:akademik.master.kategori_agenda.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.kategori_agenda.store');

        Route::put('{mKategoriAgendaId}', 'update')
            ->name('update')
            ->whereNumber('mKategoriAgendaId')
            ->middleware('permission:akademik.master.kategori_agenda.update');

        Route::delete('{mKategoriAgendaId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mKategoriAgendaId')
            ->middleware('permission:akademik.master.kategori_agenda.destroy');
    });