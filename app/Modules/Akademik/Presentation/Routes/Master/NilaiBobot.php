<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\NilaiBobotController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/nilai-bobot')
    ->name('master.nilai-bobot.')
    ->controller(NilaiBobotController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.nilai_bobot.index');

        Route::get('{mNilaiBobotId}', 'show')
            ->name('show')
            ->whereNumber('mNilaiBobotId')
            ->middleware('permission:akademik.master.nilai_bobot.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.nilai_bobot.store');

        Route::put('{mNilaiBobotId}', 'update')
            ->name('update')
            ->whereNumber('mNilaiBobotId')
            ->middleware('permission:akademik.master.nilai_bobot.update');

        Route::delete('{mNilaiBobotId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mNilaiBobotId')
            ->middleware('permission:akademik.master.nilai_bobot.destroy');
    });
