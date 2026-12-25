<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class GrantMissingSuperAdminPermissionsCommandTest extends IamFeatureTestCase
{
    public function test_command_grants_only_missing_active_permissions_to_super_admin(): void
    {
        $role = IamRoles::query()->firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => 'Super Admin',
                'status' => 'active',
                'is_system' => true,
                'is_assignable' => false,
                'metadata' => [],
            ]
        );

        $alreadyGranted = $this->createPermissionGroup('iam.existing.permission');
        $missing = $this->createPermissionGroup('iam.new.permission');
        $this->createPermissionGroup('iam.inactive.permission', ['status' => 'inactive']);

        IamRolePermissions::query()->create([
            'id_iam_roles' => $role->getKey(),
            'id_iam_permissions' => $alreadyGranted->getKey(),
        ]);

        $countBefore = IamRolePermissions::query()
            ->where('id_iam_roles', $role->getKey())
            ->count();

        $this->artisan('iam:role:grant-superadmin')
            ->expectsOutputToContain('Permission baru berhasil digrant ke role super_admin.')
            ->expectsOutputToContain('granted_count: 1')
            ->expectsOutputToContain('iam.new.permission')
            ->assertSuccessful();

        self::assertTrue(IamRolePermissions::query()->where([
            'id_iam_roles' => $role->getKey(),
            'id_iam_permissions' => $alreadyGranted->getKey(),
        ])->exists());

        self::assertTrue(IamRolePermissions::query()->where([
            'id_iam_roles' => $role->getKey(),
            'id_iam_permissions' => $missing->getKey(),
        ])->exists());

        self::assertSame($countBefore + 1, IamRolePermissions::query()
            ->where('id_iam_roles', $role->getKey())
            ->count());
    }

    public function test_command_supports_dry_run_without_writing_role_permissions(): void
    {
        IamRoles::query()->firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => 'Super Admin',
                'status' => 'active',
                'is_system' => true,
                'is_assignable' => false,
                'metadata' => [],
            ]
        );

        $this->createPermissionGroup('iam.preview.permission');

        $countBefore = IamRolePermissions::query()->count();

        $this->artisan('iam:role:grant-superadmin', [
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Dry run: permission berikut akan digrant ke role super_admin.')
            ->expectsOutputToContain('iam.preview.permission')
            ->assertSuccessful();

        self::assertSame($countBefore, IamRolePermissions::query()->count());
    }

    private function createPermissionGroup(string $code, array $overrides = []): IamPermissions
    {
        $permission = IamPermissions::query()->where('code', $code)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = new IamPermissions;
            $permission->code = $code;
            $permission->name = $overrides['name'] ?? Str::headline(str_replace('.', ' ', $code));
            $permission->module = $overrides['module'] ?? (explode('.', $code)[0] ?? 'iam');
            $permission->category = $overrides['category'] ?? (explode('.', $code)[1] ?? 'management');
            $permission->status = $overrides['status'] ?? 'active';
            $permission->is_system = $overrides['is_system'] ?? false;
            $permission->is_assignable = $overrides['is_assignable'] ?? true;
            $permission->metadata = $overrides['metadata'] ?? [];
            $permission->save();
        }

        IamRoutesPermissions::query()->updateOrCreate(
            [
                'method' => 'TEST',
                'uri_pattern' => '__tests__/permissions/'.str_replace('.', '/', $code),
            ],
            [
                'id_iam_permissions' => $permission->getKey(),
            ]
        );

        return $permission;
    }
}
