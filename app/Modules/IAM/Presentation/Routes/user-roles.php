<?php

use App\Modules\IAM\Presentation\Http\Controllers\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('users/{userId}/roles')
    ->name('users.roles.')
    ->whereNumber('userId')
    ->controller(UserRoleController::class)
    ->group(function (): void {
        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.user.roles.assign');

        Route::put('/', 'update')
            ->name('update')
            ->middleware('permission:iam.user.roles.replace');

        Route::delete('{roleId}', 'destroy')
            ->name('destroy')
            ->whereNumber('roleId')
            ->middleware('permission:iam.user.roles.revoke');
    });
