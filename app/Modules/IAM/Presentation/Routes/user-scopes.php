<?php

use App\Modules\IAM\Presentation\Http\Controllers\UserScopeController;
use Illuminate\Support\Facades\Route;

Route::prefix('users/{userId}/scopes')
    ->name('users.scopes.')
    ->whereNumber('userId')
    ->controller(UserScopeController::class)
    ->group(function (): void {
        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.user.scopes.replace');

        Route::put('/', 'update')
            ->name('update')
            ->middleware('permission:iam.user.scopes.replace');
    });
