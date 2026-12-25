<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Perwalian\AssignmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('perwalian/assignment')
    ->name('perwalian.assignment.')
    ->controller(AssignmentController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.perwalian.assignment.index');

        Route::get('{dosenPerwalianId}', 'show')
            ->name('show')
            ->whereNumber('dosenPerwalianId')
            ->middleware('permission:akademik.perwalian.assignment.show');

        Route::post('/', 'assign')
            ->name('assign')
            ->middleware('permission:akademik.perwalian.assignment.assign');

        Route::put('{dosenPerwalianId}', 'update')
            ->name('update')
            ->whereNumber('dosenPerwalianId')
            ->middleware('permission:akademik.perwalian.assignment.update');

        Route::delete('{dosenPerwalianId}', 'destroy')
            ->name('destroy')
            ->whereNumber('dosenPerwalianId')
            ->middleware('permission:akademik.perwalian.assignment.destroy');
    });
