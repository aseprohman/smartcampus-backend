<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class SyncIamSuperuserCommandTest extends IamFeatureTestCase
{
    public function test_command_outputs_summary_when_sync_succeeds(): void
    {
        config([
            'iam.super_admin.role_code' => 'super_admin',
        ]);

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

        $this->createPermission('iam.command.permission');

        $exitCode = Artisan::call('iam:sync:superuser');
        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('"role_id"', $output);
        self::assertStringContainsString('"role_code":"super_admin"', $output);
        self::assertStringContainsString('"permissions_total"', $output);
        self::assertStringContainsString('"assignments_created"', $output);
        self::assertStringContainsString('"assignments_deleted"', $output);
        self::assertStringContainsString('"super_admin_users_invalidated"', $output);
    }

    public function test_command_fails_when_active_super_admin_role_is_missing(): void
    {
        config([
            'iam.super_admin.role_code' => 'super_admin',
        ]);

        IamRoles::query()
            ->whereRaw('LOWER(code) = ?', ['super_admin'])
            ->update(['status' => 'inactive']);

        $exitCode = Artisan::call('iam:sync:superuser');

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Role super_admin aktif tidak ditemukan.', Artisan::output());
    }

    public function test_command_uses_configured_super_admin_role_code(): void
    {
        config([
            'iam.super_admin.role_code' => 'masked-super-admin',
        ]);

        IamRoles::query()->create([
            'code' => 'masked-super-admin',
            'name' => 'Masked Super Admin',
            'status' => 'active',
            'is_system' => true,
            'is_assignable' => false,
            'metadata' => [],
        ]);

        $this->createPermission('iam.command.permission.configured');

        $exitCode = Artisan::call('iam:sync:superuser');

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('"role_code":"masked-super-admin"', Artisan::output());
    }

    private function createPermission(string $code, string $status = 'active'): IamPermissions
    {
        $existing = IamPermissions::query()
            ->whereRaw("metadata->>'legacy_code' = ?", [$code])
            ->first();

        if ($existing instanceof IamPermissions) {
            $existing->status = $status;
            $existing->save();

            return $existing;
        }

        $permissionId = DB::table('iam_permissions')->insertGetId([
            'name' => Str::headline(str_replace('.', ' ', $code)),
            'description' => null,
            'id_system_modules' => null,
            'id_system_features' => null,
            'status' => $status,
            'is_system' => false,
            'is_assignable' => true,
            'is_generated' => false,
            'metadata' => json_encode(['legacy_code' => $code], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return IamPermissions::query()->findOrFail($permissionId);
    }
}
