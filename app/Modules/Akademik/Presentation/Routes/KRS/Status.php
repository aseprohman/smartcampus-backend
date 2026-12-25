<?php

use App\Modules\Akademik\Presentation\Http\Controllers\KRS\StatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('krs')
    ->name('krs.')
    ->controller(StatusController::class)
    ->group(function (): void {
        // <readmodel-block table=vw_kontrak_studi action=statusRegistrasi>
        Route::get('status-registrasi', 'statusRegistrasi')
            ->name('status-registrasi')
            ->middleware('permission:akademik.krs.status_registrasi');
        Route::post('status-registrasi/{krsMahasiswaId}/approve', 'approve')
            ->whereNumber('krsMahasiswaId')->middleware('permission:akademik.krs.status_registrasi.approve');
        Route::post('status-registrasi/{krsMahasiswaId}/reject', 'reject')
            ->whereNumber('krsMahasiswaId')->middleware('permission:akademik.krs.status_registrasi.reject');
        Route::post('register-bulk', 'registerBulk')
            ->middleware('permission:akademik.krs.register_bulk');
        // </readmodel-block>
    });
