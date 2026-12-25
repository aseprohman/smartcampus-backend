<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\TahunAkademikController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/tahun-akademik')
    ->name('master.tahun-akademik.')
    ->controller(TahunAkademikController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.tahun_akademik.index');

        Route::get('{mTahunAkademikId}', 'show')
            ->name('show')
            ->whereNumber('mTahunAkademikId')
            ->middleware('permission:akademik.master.tahun_akademik.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.tahun_akademik.store');

        Route::put('{mTahunAkademikId}', 'update')
            ->name('update')
            ->whereNumber('mTahunAkademikId')
            ->middleware('permission:akademik.master.tahun_akademik.update');

        Route::delete('{mTahunAkademikId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mTahunAkademikId')
            ->middleware('permission:akademik.master.tahun_akademik.destroy');
    });