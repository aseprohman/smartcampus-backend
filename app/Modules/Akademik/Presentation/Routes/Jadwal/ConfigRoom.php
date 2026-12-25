<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\ConfigRoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal/config-room')
    ->name('jadwal.config-room.')
    ->controller(ConfigRoomController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.jadwal.config_room.index');

        Route::get('{cpJadwalConfigRoomMatkulId}', 'show')
            ->name('show')
            ->whereNumber('cpJadwalConfigRoomMatkulId')
            ->middleware('permission:akademik.jadwal.config_room.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.jadwal.config_room.store');

        Route::post('bulk', 'bulkUpsert')
            ->name('bulk')
            ->middleware('permission:akademik.jadwal.config_room.bulk');

        Route::put('{cpJadwalConfigRoomMatkulId}', 'update')
            ->name('update')
            ->whereNumber('cpJadwalConfigRoomMatkulId')
            ->middleware('permission:akademik.jadwal.config_room.update');

        Route::delete('{cpJadwalConfigRoomMatkulId}', 'destroy')
            ->name('destroy')
            ->whereNumber('cpJadwalConfigRoomMatkulId')
            ->middleware('permission:akademik.jadwal.config_room.destroy');
    });