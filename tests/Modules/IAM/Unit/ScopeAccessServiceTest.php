<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\ScopeAccessService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleAccessScopeRules;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserAccessScopes;
use Illuminate\Support\Str;

final class ScopeAccessServiceTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootLiveDatabase();
    }

    public function test_scope_access_allows_when_no_rules_exist(): void
    {
        $user = $this->createUser(['password_policy_id' => 'auto']);
        $role = $this->createRole(['code' => 'role-no-scope-'.Str::lower(Str::random(6))]);

        $result = (new ScopeAccessService)->evaluate((string) $user->id, [(string) $role->id], ['scope_value' => 'campus-a']);

        self::assertTrue($result['allowed']);
        self::assertSame('no_scope_rules', $result['reason']);
    }

    public function test_scope_access_denies_when_required_scope_is_missing(): void
    {
        $user = $this->createUser(['password_policy_id' => 'auto']);
        $role = $this->createRole(['code' => 'role-campus-'.Str::lower(Str::random(6))]);
        $scopeCode = 'campus_'.Str::lower(Str::random(6));
        $scopeTypeId = (string) $this->createAccessScopeType([
            'code' => $scopeCode,
            'name' => 'Campus',
            'is_system' => true,
            'sort_order' => 10,
        ])->id;

        IamRoleAccessScopeRules::query()->insert([
            'id_iam_roles' => (string) $role->id,
            'id_iam_access_scope_types' => $scopeTypeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamUserAccessScopes::query()->insert([
            'id_iam_users' => (string) $user->id,
            'id_iam_access_scope_types' => $scopeTypeId,
            'scope_value' => 'campus-a',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = (new ScopeAccessService)->evaluate((string) $user->id, [(string) $role->id], [
            'scope_values' => [
                $scopeCode => ['campus-b'],
            ],
        ]);

        self::assertFalse($result['allowed']);
        self::assertSame('scope_mismatch', $result['reason']);
        self::assertCount(1, $result['missing_scope_types']);
        self::assertSame($scopeTypeId, $result['missing_scope_types'][0]['id']);
    }
}
