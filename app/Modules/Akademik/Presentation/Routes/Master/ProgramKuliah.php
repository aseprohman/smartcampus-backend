<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Master\ProgramKuliahController;
use Illuminate\Support\Facades\Route;

Route::prefix('master/program-kuliah')
    ->name('master.program-kuliah.')
    ->controller(ProgramKuliahController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.master.program_kuliah.index');

        Route::get('{programKuliahId}', 'show')
            ->name('show')
            ->whereNumber('programKuliahId')
            ->middleware('permission:akademik.master.program_kuliah.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.master.program_kuliah.store');

        Route::put('{programKuliahId}', 'update')
            ->name('update')
            ->whereNumber('programKuliahId')
            ->middleware('permission:akademik.master.program_kuliah.update');

        Route::delete('{programKuliahId}', 'destroy')
            ->name('destroy')
            ->whereNumber('programKuliahId')
            ->middleware('permission:akademik.master.program_kuliah.destroy');
    });