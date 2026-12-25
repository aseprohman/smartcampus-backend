<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\ProfilLulusanController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{mKurikulumId}/profil-lulusan')
    ->name('kurikulum.profil-lulusan.')
    ->whereNumber('mKurikulumId')
    ->controller(ProfilLulusanController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.profil_lulusan.index');

        Route::get('{obeProfilLulusanId}', 'show')
            ->name('show')
            ->whereNumber('obeProfilLulusanId')
            ->middleware('permission:akademik.kurikulum.profil_lulusan.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.profil_lulusan.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.kurikulum.profil_lulusan.bulk');

        Route::put('{obeProfilLulusanId}', 'update')
            ->name('update')
            ->whereNumber('obeProfilLulusanId')
            ->middleware('permission:akademik.kurikulum.profil_lulusan.update');

        Route::delete('{obeProfilLulusanId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeProfilLulusanId')
            ->middleware('permission:akademik.kurikulum.profil_lulusan.destroy');
    });