<?php

use App\Modules\IAM\Presentation\Http\Controllers\UserPermissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('users/{userId}/permissions')
    ->name('users.permissions.')
    ->whereNumber('userId')
    ->controller(UserPermissionController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.user.permissions.view');

        Route::put('/', 'update')
            ->name('update')
            ->middleware('permission:iam.user.permissions.replace');
    });
