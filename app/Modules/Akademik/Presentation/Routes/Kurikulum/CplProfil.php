<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\CplProfilController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/cpl-profil')
    ->name('kurikulum.cpl-profil.')
    ->controller(CplProfilController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.cpl_profil.index');

        Route::get('{obeProfilLulusanCplId}', 'show')
            ->name('show')
            ->whereNumber('obeProfilLulusanCplId')
            ->middleware('permission:akademik.kurikulum.cpl_profil.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.cpl_profil.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.cpl_profil.bulk');

        Route::put('{obeProfilLulusanCplId}', 'update')
            ->name('update')
            ->whereNumber('obeProfilLulusanCplId')
            ->middleware('permission:akademik.kurikulum.cpl_profil.update');

        Route::delete('{obeProfilLulusanCplId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeProfilLulusanCplId')
            ->middleware('permission:akademik.kurikulum.cpl_profil.destroy');
    });