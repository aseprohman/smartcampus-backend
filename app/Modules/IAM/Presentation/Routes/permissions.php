<?php

use App\Modules\IAM\Presentation\Http\Controllers\PermissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('permissions')
    ->name('permissions.')
    ->controller(PermissionController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.permission.index');

        Route::get('{permissionId}', 'show')
            ->name('show')
            ->whereNumber('permissionId')
            ->middleware('permission:iam.permission.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.permission.store');

        Route::put('{permissionId}', 'update')
            ->name('update')
            ->whereNumber('permissionId')
            ->middleware('permission:iam.permission.update');

        Route::delete('{permissionId}', 'destroy')
            ->name('destroy')
            ->whereNumber('permissionId')
            ->middleware('permission:iam.permission.destroy');
    });
