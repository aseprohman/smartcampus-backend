<?php

use App\Modules\IAM\Presentation\Http\Controllers\RolePermissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('roles/{roleId}/permissions')
    ->name('roles.permissions.')
    ->whereNumber('roleId')
    ->controller(RolePermissionController::class)
    ->group(function (): void {
        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.role.permissions.replace');

        Route::put('/', 'update')
            ->name('update')
            ->middleware('permission:iam.role.permissions.replace');
    });
