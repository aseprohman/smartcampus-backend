<?php

namespace App\Modules\IAM\Infrastructure;

use App\Modules\IAM\Infrastructure\Auth\PassportUidUserProvider;
use App\Modules\IAM\Application\Commands\CreateMissingStudentUsersCommand;
use App\Modules\IAM\Application\Commands\CreateSuperAdminUserCommand;
use App\Modules\IAM\Application\Commands\FindPermissionInUserCacheCommand;
use App\Modules\IAM\Application\Commands\InvalidateUserPermissionCacheCommand;
use App\Modules\IAM\Application\Commands\ImportWorkspaceMenusCommand;
use App\Modules\IAM\Application\Commands\PrepareMeteorologyLmsIdentitiesCommand;
use App\Modules\IAM\Application\Commands\ResetIamRouteCatalogCommand;
use App\Modules\IAM\Application\Commands\SyncIamPermissionsCommand;
use App\Modules\IAM\Application\Commands\SyncIamRoutesCommand;
use App\Modules\IAM\Application\Commands\SyncIamSuperuserCommand;

use App\Modules\IAM\Application\Services\SessionService;
use App\Modules\IAM\Domain\Contracts\AuditEventRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\IamRoutesRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\IamRolePermissionsRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\IamRoutesPermissionsRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\IdentityProviderRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\PasswordPolicyRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\PermissionRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\SecurityEventRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\SessionRepositoryInterface;
use App\Modules\IAM\Domain\Contracts\UserRepositoryInterface;
use App\Modules\IAM\Domain\Policies\AccessScopeTypePolicy;
use App\Modules\IAM\Domain\Policies\IamRoutesPolicy;
use App\Modules\IAM\Domain\Policies\IamRolePermissionsPolicy;
use App\Modules\IAM\Domain\Policies\IamRoutesPermissionsPolicy;
use App\Modules\IAM\Domain\Policies\IdentityProviderPolicy;
use App\Modules\IAM\Domain\Policies\OAuthClientPolicy;
use App\Modules\IAM\Domain\Policies\PasswordPolicyPolicy;
use App\Modules\IAM\Domain\Policies\PermissionPolicy;
use App\Modules\IAM\Domain\Policies\RolePolicy;
use App\Modules\IAM\Domain\Policies\UserPolicy;
use App\Modules\IAM\Infrastructure\Console\Commands\ValidateRoutePermissionsCommand;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Repositories\EloquentIdentityProviderRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentIamRoutesRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentIamRolePermissionsRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentIamRoutesPermissionsRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentOAuthClientRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentPasswordPolicyRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentPermissionRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentRoleRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentRoutePermissionRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentSessionRepository;
use App\Modules\IAM\Infrastructure\Repositories\EloquentUserRepository;
use App\Modules\IAM\Infrastructure\OAuth\PassportUidUserRepository;
use App\Modules\IAM\Infrastructure\Repositories\MongoAuditEventRepository;
use App\Modules\IAM\Infrastructure\Repositories\MongoSecurityEventRepository;
use App\Modules\IAM\Presentation\Http\Middleware\EnsureActiveAccount;
use App\Modules\IAM\Presentation\Http\Middleware\EnsureIamCorrelationId;
use App\Modules\IAM\Presentation\Http\Middleware\EnsureOAuthClient;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\IAM\Presentation\Http\Middleware\EnsureWebSuperuser;
use App\Modules\IAM\Presentation\Http\Middleware\LogIamApiRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Bridge\UserRepository as PassportBridgeUserRepository;
use Laravel\Passport\Guards\TokenGuard;
use Laravel\Passport\Passport;

final class IAMServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Auth::provider('iam-passport-eloquent', function ($app, array $config): PassportUidUserProvider {
            return new PassportUidUserProvider($app['hash'], $config['model']);
        });

        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, EloquentRoleRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, EloquentPermissionRepository::class);
        $this->app->bind(IamRoutesRepositoryInterface::class, EloquentIamRoutesRepository::class);
        $this->app->bind(IamRolePermissionsRepositoryInterface::class, EloquentIamRolePermissionsRepository::class);
        $this->app->bind(IamRoutesPermissionsRepositoryInterface::class, EloquentIamRoutesPermissionsRepository::class);
        $this->app->bind(RoutePermissionRepositoryInterface::class, EloquentRoutePermissionRepository::class);
        $this->app->bind(OAuthClientRepositoryInterface::class, EloquentOAuthClientRepository::class);
        $this->app->bind(IdentityProviderRepositoryInterface::class, EloquentIdentityProviderRepository::class);
        $this->app->bind(PasswordPolicyRepositoryInterface::class, EloquentPasswordPolicyRepository::class);
        $this->app->bind(SessionRepositoryInterface::class, EloquentSessionRepository::class);
        $this->app->bind(AuditEventRepositoryInterface::class, MongoAuditEventRepository::class);
        $this->app->bind(SecurityEventRepositoryInterface::class, MongoSecurityEventRepository::class);
        $this->app->bind(PassportBridgeUserRepository::class, PassportUidUserRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Routes/web.php');
        $this->configurePassport();
        $this->registerMiddlewares();
        $this->registerPolicies();
        $this->registerAuthGuard();
        $this->registerCommands();
    }

    private function configurePassport(): void
    {
        if (! config('iam.passport.enabled', true)) {
            return;
        }

        Passport::tokensExpireIn(now()->addMinutes((int) config('iam.passport.access_token_ttl_minutes', 1440)));
        Passport::refreshTokensExpireIn(now()->addDays((int) config('iam.passport.refresh_token_ttl_days', 30)));
        Passport::personalAccessTokensExpireIn(now()->addDays((int) config('iam.passport.personal_access_token_ttl_days', 180)));

        if (config('iam.passport.password_grant_enabled', true)) {
            Passport::enablePasswordGrant();
        }

        Passport::tokensCan([]);
        Passport::defaultScopes([]);
    }

    private function registerMiddlewares(): void
    {
        $router = $this->app['router'];

        $router->aliasMiddleware('permission', EnsurePermission::class);
        $router->aliasMiddleware('iam.active', EnsureActiveAccount::class);
        $router->aliasMiddleware('iam.api-log', LogIamApiRequest::class);
        $router->aliasMiddleware('iam.correlation', EnsureIamCorrelationId::class);
        $router->aliasMiddleware('iam.oauth-client', EnsureOAuthClient::class);
        $router->aliasMiddleware('iam.web.superuser', EnsureWebSuperuser::class);
    }

    private function registerPolicies(): void
    {
        $policies = [
            IamRoutes::class => IamRoutesPolicy::class,
            IamRolePermissions::class => IamRolePermissionsPolicy::class,
            IamRoutesPermissions::class => IamRoutesPermissionsPolicy::class,
            IamUsers::class => UserPolicy::class,
            IamRoles::class => RolePolicy::class,
            IamPermissions::class => PermissionPolicy::class,
            IamAccessScopeTypes::class => AccessScopeTypePolicy::class,
            OAuthClient::class => OAuthClientPolicy::class,
            IamIdentityProviders::class => IdentityProviderPolicy::class,
            IamPasswordPolicies::class => PasswordPolicyPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (! class_exists($policy)) {
                continue;
            }

            Gate::policy($model, $policy);
        }
    }

    private function registerAuthGuard(): void
    {
        Auth::viaRequest('iam-token', function ($request) {
            if (trim((string) ($request->bearerToken() ?? '')) !== '') {
                $passportGuard = $this->app->make(TokenGuard::class);
                $passportUser = $passportGuard->user();

                if ($passportUser !== null && method_exists($passportUser, 'token')) {
                    $request->attributes->set('iam.access_token', $passportUser->token());

                    return $passportUser;
                }
            }

            $sessionToken = trim((string) ($request->headers->get('X-Session-Token') ?? $request->input('session_token', '')));

            if ($sessionToken === '') {
                return null;
            }

            $session = app(SessionService::class)->findActiveByPlainToken($sessionToken);

            if ($session?->user !== null && $session->user->deleted_at === null) {
                $request->attributes->set('iam.session', $session);

                return $session->user;
            }

            return null;
        });
    }

    private function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            ValidateRoutePermissionsCommand::class,
            CreateMissingStudentUsersCommand::class,
            CreateSuperAdminUserCommand::class,
            FindPermissionInUserCacheCommand::class,
            InvalidateUserPermissionCacheCommand::class,
            ImportWorkspaceMenusCommand::class,
            PrepareMeteorologyLmsIdentitiesCommand::class,
            ResetIamRouteCatalogCommand::class,
            SyncIamRoutesCommand::class,
            SyncIamPermissionsCommand::class,
            SyncIamSuperuserCommand::class,
        ]);
    }
}
