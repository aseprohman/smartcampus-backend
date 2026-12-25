<?php

use App\Modules\IAM\Presentation\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')
    ->name('users.')
    ->controller(UserController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:iam.user.index');

        Route::get('{userId}', 'show')
            ->name('show')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:iam.user.store');

        Route::put('{userId}', 'update')
            ->name('update')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.update');

        Route::delete('{userId}', 'destroy')
            ->name('destroy')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.destroy');

        Route::post('{userId}/activate', 'activate')
            ->name('activate')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.activate');

        Route::post('{userId}/deactivate', 'deactivate')
            ->name('deactivate')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.deactivate');

        Route::post('{userId}/lock', 'lock')
            ->name('lock')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.lock');

        Route::post('{userId}/unlock', 'unlock')
            ->name('unlock')
            ->whereNumber('userId')
            ->middleware('permission:iam.user.unlock');
    });
