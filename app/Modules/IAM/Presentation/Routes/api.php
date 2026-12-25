<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/iam')
    ->name('iam.')
    ->middleware(['api', 'force.json', 'iam.correlation', 'request.id', 'security.headers'])
    ->group(function (): void {
        require __DIR__.'/public.php';

        Route::middleware(['auth:api', 'iam.active', 'iam.api-log'])->group(function (): void {
            require __DIR__.'/auth.php';
            require __DIR__.'/access-management.php';
            require __DIR__.'/oauth-tokens.php';
            require __DIR__.'/access-scope-types.php';
            if (config('iam.oauth_scope_management_enabled', false)) {
                require __DIR__.'/oauth-scopes.php';
            }
            require __DIR__.'/password-policies.php';
            require __DIR__.'/roles.php';
            require __DIR__.'/routes.php';
            require __DIR__.'/role-permissions.php';
            require __DIR__.'/RolePermissions.php';
            require __DIR__.'/role-access-scope-rules.php';
            require __DIR__.'/workspace-menus.php';
            require __DIR__.'/permissions.php';
            require __DIR__.'/RoutesOnPermissions.php';
            require __DIR__.'/route-permissions.php';
            require __DIR__.'/sessions.php';
            require __DIR__.'/users.php';
            require __DIR__.'/user-roles.php';
            require __DIR__.'/user-permissions.php';
            require __DIR__.'/user-profile.php';
            require __DIR__.'/user-scopes.php';
            require __DIR__.'/identity-providers.php';
            require __DIR__.'/oauth-clients.php';
            require __DIR__.'/audit-events.php';
            require __DIR__.'/security-events.php';
        });
    });
