<?php

namespace Tests\Feature\Modules\Library;

use App\Core\Application\Exceptions\BusinessRuleException;
use App\Modules\Library\Application\Services\Circulation\LoanOverdueCalculator;
use App\Modules\Library\Application\Services\Circulation\LoanPolicyResolver;
use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryPhaseTwoTest extends IamFeatureTestCase
{
    public function test_phase_two_routes_have_the_expected_permissions(): void
    {
        $expected = [
            'library.members.index' => 'library.members.view', 'library.members.store' => 'library.members.create',
            'library.members.renew' => 'library.members.renew', 'library.members.suspend' => 'library.members.suspend',
            'library.loan-policies.index' => 'library.loan-policy.view', 'library.loan-policies.store' => 'library.loan-policy.manage',
            'library.circulation.borrow' => 'library.circulation.borrow', 'library.circulation.return' => 'library.circulation.return',
            'library.circulation.renew' => 'library.circulation.renew', 'library.loans.index' => 'library.circulation.view',
            'library.loans.events' => 'library.circulation.view',
        ];
        foreach ($expected as $name => $permission) {
            $route = Route::getRoutes()->getByName($name);
            self::assertNotNull($route, $name);
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
        }
    }

    public function test_seed_data_and_legacy_columns_are_preserved(): void
    {
        $this->seed(LibraryDatabaseSeeder::class);
        self::assertSame(['EMPLOYEE', 'EXTERNAL', 'LECTURER', 'STUDENT'], DB::table('digilib_membership_types')->orderBy('code')->pluck('code')->all());
        self::assertSame(4, DB::table('digilib_loan_policies')->whereNull('collection_type_id')->whereNull('material_type_id')->count());
        self::assertSame(12, DB::table('iam_permissions')->whereIn('name', [
            'library.members.view', 'library.members.create', 'library.members.update', 'library.members.suspend', 'library.members.renew',
            'library.loan-policy.view', 'library.loan-policy.manage', 'library.circulation.view', 'library.circulation.borrow',
            'library.circulation.return', 'library.circulation.renew', 'library.circulation.override',
        ])->where('status', 'active')->count());
        self::assertTrue(Schema::hasColumn('digilib_memberships', 'legacy_source_id'));
        self::assertTrue(Schema::hasColumn('digilib_loans', 'legacy_source_id'));
    }

    public function test_policy_resolver_prefers_the_most_specific_then_priority(): void
    {
        $this->seed(LibraryDatabaseSeeder::class);
        $type = (int) DB::table('digilib_membership_types')->where('code', 'STUDENT')->value('id');
        $collection = (int) DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id');
        $material = (int) DB::table('digilib_material_types')->where('code', 'BOOK')->value('id');
        $id = DB::table('digilib_loan_policies')->insertGetId(['membership_type_id' => $type, 'collection_type_id' => $collection, 'material_type_id' => $material, 'loan_days' => 3, 'max_items' => 1, 'max_renewals' => 0, 'fine_per_day' => 0, 'grace_days' => 0, 'reservation_allowed' => true, 'priority' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        self::assertSame($id, app(LoanPolicyResolver::class)->resolve($type, $collection, $material)->id);
    }

    public function test_policy_resolver_falls_back_deterministically_and_ignores_inactive_policy(): void
    {
        $this->seed(LibraryDatabaseSeeder::class);
        $type = (int) DB::table('digilib_membership_types')->where('code', 'STUDENT')->value('id');
        $collection = (int) DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id');
        $material = (int) DB::table('digilib_material_types')->where('code', 'BOOK')->value('id');
        DB::table('digilib_loan_policies')->where('membership_type_id', $type)->update(['is_active' => false]);

        $default = $this->policy($type, null, null, 10, true);
        $collectionLow = $this->policy($type, $collection, null, 20, true);
        $collectionHigh = $this->policy($type, $collection, null, 30, true);
        $this->policy($type, $collection, $material, 100, false);

        $resolver = app(LoanPolicyResolver::class);
        self::assertSame($collectionHigh, $resolver->resolve($type, $collection, $material)->id);
        self::assertNotSame($collectionLow, $resolver->resolve($type, $collection, $material)->id);
        self::assertSame($default, $resolver->resolve($type, null, $material)->id);
    }

    public function test_missing_policy_has_stable_error_code_and_overdue_uses_grace(): void
    {
        try {
            app(LoanPolicyResolver::class)->resolve(32767, null, null);
            self::fail('Expected missing policy exception.');
        } catch (BusinessRuleException $exception) {
            self::assertSame('LOAN_POLICY_NOT_FOUND', $exception->errorCode());
        }
        $days = app(LoanOverdueCalculator::class)->days(CarbonImmutable::parse('2026-08-01'), CarbonImmutable::parse('2026-08-05'), 1);
        self::assertSame(3, $days);
    }

    private function policy(int $type, ?int $collection, ?int $material, int $priority, bool $active): int
    {
        return (int) DB::table('digilib_loan_policies')->insertGetId([
            'membership_type_id' => $type,
            'collection_type_id' => $collection,
            'material_type_id' => $material,
            'loan_days' => 7,
            'max_items' => 5,
            'max_renewals' => 2,
            'fine_per_day' => 0,
            'grace_days' => 0,
            'reservation_allowed' => true,
            'priority' => $priority,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
