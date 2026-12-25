<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final readonly class AuthorizationContextResponseBuilder
{
    public function __construct(
        private PermissionService $permissions,
        private IamUserIdentityResolver $identities,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(IamUsers $user): array
    {
        $user->loadMissing(['mapping', 'roles', 'accessScopes.accessScopeType']);
        $identity = $this->identities->resolve($user);

        if ((bool) $user->must_change_password) {
            return [
                'user' => $this->serializeUser($user, $identity),
                'identity' => $identity,
                ...$this->serializeUserMapping($user),
                'roles' => [],
                'role_details' => [],
                'permissions' => [],
                'scopes' => [],
                'menus' => [],
            ];
        }

        $snapshot = $this->permissions->userLoginSnapshotForUser($user);

        return [
            'user' => $this->serializeUser($user, $identity),
            'identity' => $identity,
            'mahasiswa' => $snapshot['mahasiswa'] ?? null,
            'dosenstaff' => $snapshot['dosenstaff'] ?? null,
            'pmbcalon' => $snapshot['pmbcalon'] ?? null,
            'roles' => array_values($snapshot['roles'] ?? []),
            'role_details' => $this->serializeRoleDetails($user),
            'permissions' => array_values($snapshot['permissions'] ?? []),
            'menus' => array_values($snapshot['menus'] ?? []),
            'scopes' => array_values($snapshot['scopes'] ?? []),
        ];
    }

    /**
     * @return array{mahasiswa:?int,dosenstaff:?int,pmbcalon:?int}
     */
    private function serializeUserMapping(IamUsers $user): array
    {
        return [
            'mahasiswa' => $user->mapping?->id_mahasiswa,
            'dosenstaff' => $user->mapping?->id_dosen_staff,
            'pmbcalon' => $user->mapping?->id_pmb_calon,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(IamUsers $user, array $identity): array
    {
        return [
            'id' => $user->id,
            'name' => $identity['nama_lengkap'],
            'username' => $user->username,
            'email' => $user->email,
            'status' => $user->status,
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }

    /**
     * @return array<int, array{id:int|string, code:string, name:string}>
     */
    private function serializeRoleDetails(IamUsers $user): array
    {
        return $user->roles
            ->map(static function ($role): array {
                return [
                    'id' => $role->id,
                    'code' => $role->code,
                    'name' => $role->name,
                ];
            })
            ->values()
            ->all();
    }
}
