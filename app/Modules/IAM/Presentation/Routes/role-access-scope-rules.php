<?php

use App\Modules\IAM\Presentation\Http\Controllers\RoleAccessScopeRuleController;
use Illuminate\Support\Facades\Route;

Route::prefix('roles/{roleId}/access-scope-rules')
    ->name('roles.access-scope-rules.')
    ->whereNumber('roleId')
    ->controller(RoleAccessScopeRuleController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.role.access_scope_rules.view');

        Route::put('/', 'update')
            ->name('update')
            ->middleware('permission:iam.role.access_scope_rules.replace');
    });
