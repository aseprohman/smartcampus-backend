<?php

use App\Modules\IAM\Presentation\Http\Controllers\WorkspaceMenuManagementController;
use App\Modules\IAM\Presentation\Http\Controllers\WorkspaceNavigationController;
use Illuminate\Support\Facades\Route;

Route::get('navigation', [WorkspaceNavigationController::class, 'index'])
    ->name('navigation.index');

Route::prefix('workspaces')->name('workspaces.')->controller(WorkspaceMenuManagementController::class)->group(function (): void {
    Route::get('/', 'index')->name('index')->middleware('permission:iam.workspace.index');
    Route::post('/', 'store')->name('store')->middleware('permission:iam.workspace.store');
    Route::put('{workspace}', 'update')->name('update')->middleware('permission:iam.workspace.update');
    Route::get('{workspace}/menus', 'menus')->name('menus.index')->middleware('permission:iam.workspace_menu.index');
    Route::post('{workspace}/menus', 'storeMenu')->name('menus.store')->middleware('permission:iam.workspace_menu.store');
    Route::put('{workspace}/menus/{menu}', 'updateMenu')->name('menus.update')->middleware('permission:iam.workspace_menu.update');
    Route::delete('{workspace}/menus/{menu}', 'destroyMenu')->name('menus.destroy')->middleware('permission:iam.workspace_menu.destroy');
    Route::put('{workspace}/menus-reorder', 'reorder')->name('menus.reorder')->middleware('permission:iam.workspace_menu.reorder');
});

Route::prefix('roles/{role}/workspaces/{workspace}/menus')->name('role-workspace-menus.')->controller(WorkspaceMenuManagementController::class)->group(function (): void {
    Route::get('/', 'roleMenus')->name('show')->middleware('permission:iam.role_workspace_menu.show');
    Route::put('/', 'replaceRoleMenus')->name('replace')->middleware('permission:iam.role_workspace_menu.replace');
});
