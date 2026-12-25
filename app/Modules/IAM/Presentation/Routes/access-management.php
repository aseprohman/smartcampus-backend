<?php

use App\Modules\IAM\Presentation\Http\Controllers\AccessManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('access-management')
    ->name('access-management.')
    ->controller(AccessManagementController::class)
    ->group(function (): void {
        Route::get('summary', 'summary')
            ->name('summary')
            ->middleware('permission:iam.access_management.summary');
        Route::get('users/{userId}', 'user')
            ->name('users.show')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.access_overview.view');
        Route::get('roles/{roleId}', 'role')
            ->name('roles.show')
            ->whereNumber('roleId')
            ->middleware('permission:iam.role.access_overview.view');
        Route::get('permissions/{permissionId}', 'permission')
            ->name('permissions.show')
            ->whereNumber('permissionId')
            ->middleware('permission:iam.permission.usage.view');
    });
