<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\DokumenController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{mKurikulumId}/dokumen')
    ->name('kurikulum.dokumen.')
    ->whereNumber('mKurikulumId')
    ->controller(DokumenController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.dokumen.index');

        Route::get('{mKurikulumDokumenId}', 'show')
            ->name('show')
            ->whereNumber('mKurikulumDokumenId')
            ->middleware('permission:akademik.kurikulum.dokumen.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.dokumen.store');

        Route::put('{mKurikulumDokumenId}', 'update')
            ->name('update')
            ->whereNumber('mKurikulumDokumenId')
            ->middleware('permission:akademik.kurikulum.dokumen.update');

        Route::delete('{mKurikulumDokumenId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mKurikulumDokumenId')
            ->middleware('permission:akademik.kurikulum.dokumen.destroy');
    });