<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\ConfigAvailabilityController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/config-availability')
    ->name('jadwal.config-availability.')
    ->controller(ConfigAvailabilityController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.config_availability.index');

        Route::get('{cpJadwalConfigAvailabilityId}', 'show')
            ->name('show')
            ->whereNumber('cpJadwalConfigAvailabilityId')
            ->middleware('permission:akademik.jadwal.config_availability.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.config_availability.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.jadwal.config_availability.bulk');

        Route::put('{cpJadwalConfigAvailabilityId}', 'update')
            ->name('update')
            ->whereNumber('cpJadwalConfigAvailabilityId')
            ->middleware('permission:akademik.jadwal.config_availability.update');

        Route::delete('{cpJadwalConfigAvailabilityId}', 'destroy')
            ->name('destroy')
            ->whereNumber('cpJadwalConfigAvailabilityId')
            ->middleware('permission:akademik.jadwal.config_availability.destroy');
    });