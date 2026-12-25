<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\ConfigMainController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/config-main')
    ->name('jadwal.config-main.')
    ->controller(ConfigMainController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.config_main.index');

        Route::get('{cpJadwalConfigMainId}', 'show')
            ->name('show')
            ->whereNumber('cpJadwalConfigMainId')
            ->middleware('permission:akademik.jadwal.config_main.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.config_main.store');

        Route::post('bulk', 'bulkUpdate')
            ->name('bulk')
            ->middleware('permission:akademik.jadwal.config_main.bulk');

        Route::put('{cpJadwalConfigMainId}', 'update')
            ->name('update')
            ->whereNumber('cpJadwalConfigMainId')
            ->middleware('permission:akademik.jadwal.config_main.update');

        Route::delete('{cpJadwalConfigMainId}', 'destroy')
            ->name('destroy')
            ->whereNumber('cpJadwalConfigMainId')
            ->middleware('permission:akademik.jadwal.config_main.destroy');
    });
