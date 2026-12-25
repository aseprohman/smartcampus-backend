<?php

use App\Modules\IAM\Presentation\Http\Controllers\PasswordPolicyController;
use Illuminate\Support\Facades\Route;

Route::prefix('password-policies')
    ->name('password-policies.')
    ->controller(PasswordPolicyController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.password_policy.index');

        Route::get('default', 'showDefaultPolicy')
            ->name('default')
            ->middleware('permission:iam.password_policy.default');

        Route::get('default/active', 'showActiveDefaultPolicy')
            ->name('default.active')
            ->middleware('permission:iam.password_policy.active_default');

        Route::get('{passwordPolicyId}', 'show')
            ->name('show')
            ->whereUuid('passwordPolicyId')
            ->middleware('permission:iam.password_policy.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.password_policy.store');

        Route::put('{passwordPolicyId}', 'update')
            ->name('update')
            ->whereUuid('passwordPolicyId')
            ->middleware('permission:iam.password_policy.update');

        Route::delete('{passwordPolicyId}', 'destroy')
            ->name('destroy')
            ->whereUuid('passwordPolicyId')
            ->middleware('permission:iam.password_policy.destroy');

        Route::post('{passwordPolicyId}/set-default', 'setDefault')
            ->name('set-default')
            ->whereUuid('passwordPolicyId')
            ->middleware('permission:iam.password_policy.set_default');

        Route::post('{passwordPolicyId}/activate', 'activate')
            ->name('activate')
            ->whereUuid('passwordPolicyId')
            ->middleware('permission:iam.password_policy.activate');

        Route::post('{passwordPolicyId}/deactivate', 'deactivate')
            ->name('deactivate')
            ->whereUuid('passwordPolicyId')
            ->middleware('permission:iam.password_policy.deactivate');
    });
