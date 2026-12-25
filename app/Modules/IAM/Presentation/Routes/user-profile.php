<?php

use App\Modules\IAM\Presentation\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('users/{userId}/profile')
    ->name('users.profile.')
    ->whereNumber('userId')
    ->controller(UserProfileController::class)
    ->group(function (): void {
        Route::get('/', 'show')
            ->name('show')
            ->middleware('permission:iam.user.profile.view');

        Route::put('/', 'update')
            ->name('update')
            ->middleware('permission:iam.user.profile.update');
    });
