<?php

use App\Modules\IAM\Presentation\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('roles')
    ->name('roles.')
    ->controller(RoleController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.role.index');

        Route::get('{roleId}', 'show')
            ->name('show')
            ->whereNumber('roleId')
            ->middleware('permission:iam.role.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.role.store');

        Route::put('{roleId}', 'update')
            ->name('update')
            ->whereNumber('roleId')
            ->middleware('permission:iam.role.update');

        Route::delete('{roleId}', 'destroy')
            ->name('destroy')
            ->whereNumber('roleId')
            ->middleware('permission:iam.role.destroy');
    });
