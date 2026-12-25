<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Penilaian\TranskripNilaiController;
use Illuminate\Support\Facades\Route;

Route::prefix('penilaian/{studiTranskripId}/transkrip-nilai')
    ->name('penilaian.transkrip-nilai.')
    ->whereNumber('studiTranskripId')
    ->controller(TranskripNilaiController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.penilaian.transkrip_nilai.index');

        Route::get('{studiTranskripNilaiId}', 'show')
            ->name('show')
            ->whereNumber('studiTranskripNilaiId')
            ->middleware('permission:akademik.penilaian.transkrip_nilai.show');

        Route::put('{studiTranskripNilaiId}', 'update')
            ->name('update')
            ->whereNumber('studiTranskripNilaiId')
            ->middleware('permission:akademik.penilaian.transkrip_nilai.update');
    });