<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum\RpsPertemuanCpmkController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurikulum/rps-pertemuan-cpmk')
    ->name('kurikulum.rps-pertemuan-cpmk.')
    ->controller(RpsPertemuanCpmkController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan_cpmk.index');

        Route::get('{obeRpsPertemuanCpmkId}', 'show')
            ->name('show')
            ->whereNumber('obeRpsPertemuanCpmkId')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan_cpmk.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan_cpmk.store');

        Route::put('{obeRpsPertemuanCpmkId}', 'update')
            ->name('update')
            ->whereNumber('obeRpsPertemuanCpmkId')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan_cpmk.update');

        Route::delete('{obeRpsPertemuanCpmkId}', 'destroy')
            ->name('destroy')
            ->whereNumber('obeRpsPertemuanCpmkId')
            ->middleware('permission:akademik.kurikulum.rps_pertemuan_cpmk.destroy');
    });