<?php

use App\Modules\IAM\Presentation\Http\Controllers\RolePermissionsController;
use Illuminate\Support\Facades\Route;

Route::prefix('role-permissions')
    ->name('role-permissions.')
    ->controller(RolePermissionsController::class)
    ->group(function (): void {
        Route::post('bulk', 'bulk')
            ->name('bulk')
            ->middleware('permission:iam.role_permission.bulk');

        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.role_permission.index');

        Route::get('{rolePermissionId}', 'show')
            ->name('show')
            ->whereNumber('rolePermissionId')
            ->middleware('permission:iam.role_permission.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.role_permission.store');

        Route::put('{rolePermissionId}', 'update')
            ->name('update')
            ->whereNumber('rolePermissionId')
            ->middleware('permission:iam.role_permission.update');

        Route::delete('{rolePermissionId}', 'destroy')
            ->name('destroy')
            ->whereNumber('rolePermissionId')
            ->middleware('permission:iam.role_permission.destroy');
    });
