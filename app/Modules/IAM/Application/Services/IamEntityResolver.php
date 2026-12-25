<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Queries\GetAccessScopeTypeDetailQuery;
use App\Modules\IAM\Application\Queries\GetIdentityProviderDetailQuery;
use App\Modules\IAM\Application\Queries\GetOAuthClientDetailQuery;
use App\Modules\IAM\Application\Queries\GetOAuthScopeDetailQuery;
use App\Modules\IAM\Application\Queries\GetPermissionDetailQuery;
use App\Modules\IAM\Application\Queries\GetRoleAccessScopeRulesQuery;
use App\Modules\IAM\Application\Queries\GetRoleDetailQuery;
use App\Modules\IAM\Application\Queries\GetUserDetailQuery;
use App\Modules\IAM\Application\Queries\GetUserPermissionsQuery;
use App\Modules\IAM\Application\Queries\GetUserProfileQuery;
use App\Modules\IAM\Domain\Contracts\PasswordPolicyRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final readonly class IamEntityResolver
{
    public function __construct(
        private GetUserDetailQuery $users,
        private GetUserPermissionsQuery $userPermissions,
        private GetUserProfileQuery $userProfiles,
        private GetRoleDetailQuery $roles,
        private GetRoleAccessScopeRulesQuery $roleAccessScopeRules,
        private GetPermissionDetailQuery $permissions,
        private GetAccessScopeTypeDetailQuery $accessScopeTypes,
        private GetOAuthScopeDetailQuery $oauthScopes,
        private GetOAuthClientDetailQuery $oauthClients,
        private GetIdentityProviderDetailQuery $identityProviders,
        private PasswordPolicyRepositoryInterface $passwordPolicies,
    ) {}

    public function user(string $id): ?IamUsers
    {
        $user = $this->users->execute($id);

        return $user instanceof IamUsers ? $user : null;
    }

    public function userPermissions(string $id): ?IamUsers
    {
        $user = $this->userPermissions->execute($id);

        return $user instanceof IamUsers ? $user : null;
    }

    public function userProfile(string $id): ?IamUsers
    {
        $user = $this->userProfiles->execute($id);

        return $user instanceof IamUsers ? $user : null;
    }

    public function role(string $id): ?IamRoles
    {
        $role = $this->roles->execute($id);

        return $role instanceof IamRoles ? $role : null;
    }

    public function roleAccessScopeRules(string $id): ?IamRoles
    {
        $role = $this->roleAccessScopeRules->execute($id);

        return $role instanceof IamRoles ? $role : null;
    }

    public function permission(string $id): IamPermissions
    {
        $permission = $this->permissions->execute($id);

        if (! $permission instanceof IamPermissions) {
            abort(404, 'Permission not found.');
        }

        return $permission;
    }

    public function passwordPolicy(string $id): IamPasswordPolicies
    {
        $passwordPolicy = $this->passwordPolicies->findById($id);

        if (! $passwordPolicy instanceof IamPasswordPolicies) {
            abort(404, 'Password policy not found.');
        }

        return $passwordPolicy;
    }

    public function accessScopeType(string $id): IamAccessScopeTypes
    {
        $accessScopeType = $this->accessScopeTypes->execute($id);

        if (! $accessScopeType instanceof IamAccessScopeTypes) {
            abort(404, 'Access scope type not found.');
        }

        return $accessScopeType;
    }

    public function oauthScope(string $id): IamOauthScopes
    {
        $oauthScope = $this->oauthScopes->execute($id);

        if (! $oauthScope instanceof IamOauthScopes) {
            abort(404, 'OAuth scope not found.');
        }

        return $oauthScope;
    }

    public function oauthClient(string $id, bool $withTrashed = false): OAuthClient
    {
        $client = $this->oauthClients->execute($id, $withTrashed);

        if (! $client instanceof OAuthClient) {
            throw new ApiException('OAuth client not found.', 404, ErrorCode::NOT_FOUND->value);
        }

        return $client;
    }

    public function identityProvider(string $id, bool $withTrashed = false): IamIdentityProviders
    {
        $provider = $this->identityProviders->execute($id, $withTrashed);

        if (! $provider instanceof IamIdentityProviders) {
            throw new ApiException('Identity provider not found.', 404, ErrorCode::NOT_FOUND->value);
        }

        return $provider;
    }
}
