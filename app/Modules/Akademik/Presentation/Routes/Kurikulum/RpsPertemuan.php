<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\RpsPertemuanController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/{obeRpId}/rps-pertemuan')
    ->name('kurikulum.rps-pertemuan.')
    ->whereNumber('obeRpId')
    ->controller(RpsPertemuanController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan.index');

        Route::get('{obeRpsPertemuanId}', 'show')
            ->name('show')
            ->whereNumber('obeRpsPertemuanId')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan.store');

        Route::put('{obeRpsPertemuanId}', 'update')
            ->name('update')
            ->whereNumber('obeRpsPertemuanId')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan.update');

        Route::delete('{obeRpsPertemuanId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeRpsPertemuanId')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan.destroy');
    });