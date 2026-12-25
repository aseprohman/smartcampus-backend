<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\ConfigTimeController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/config-time')
    ->name('jadwal.config-time.')
    ->controller(ConfigTimeController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.config_time.index');

        Route::get('{cpJadwalConfigTimeId}', 'show')
            ->name('show')
            ->whereNumber('cpJadwalConfigTimeId')
            ->middleware('permission:akademik.jadwal.config_time.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.config_time.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.jadwal.config_time.bulk');

        Route::put('{cpJadwalConfigTimeId}', 'update')
            ->name('update')
            ->whereNumber('cpJadwalConfigTimeId')
            ->middleware('permission:akademik.jadwal.config_time.update');

        Route::delete('{cpJadwalConfigTimeId}', 'destroy')
            ->name('destroy')
            ->whereNumber('cpJadwalConfigTimeId')
            ->middleware('permission:akademik.jadwal.config_time.destroy');
    });