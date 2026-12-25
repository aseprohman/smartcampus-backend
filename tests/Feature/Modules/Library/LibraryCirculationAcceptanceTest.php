<?php

namespace Tests\Feature\Modules\Library;

use App\Core\Application\Exceptions\BusinessRuleException;
use App\Core\Application\Exceptions\ConflictException;
use App\Modules\Library\Application\Actions\Membership\ActivateMembershipAction;
use App\Modules\Library\Application\Actions\Membership\RenewMembershipAction;
use App\Modules\Library\Application\Actions\Membership\SuspendMembershipAction;
use App\Modules\Library\Application\DTO\Circulation\IndexDigilibLoanData;
use App\Modules\Library\Application\Queries\Circulation\GetDigilibLoansListQuery;
use App\Modules\Library\Application\Services\Circulation\LibraryCirculationService;
use App\Modules\Library\Domain\Events\LibraryItemBorrowed;
use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryCirculationAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
    }

    public function test_register_duplicate_invalid_user_and_unauthorized_management(): void
    {
        $typeId = $this->studentTypeId();
        $actor = $this->createUser();
        $number = 'LIB-'.Str::upper(Str::random(10));
        $this->actingAs($actor, 'api')->postJson('/api/library/members', [
            'user_id' => $actor->id, 'member_number' => $number, 'membership_type_id' => $typeId,
            'active_from' => today()->toDateString(), 'active_until' => today()->addYear()->toDateString(),
        ])->assertForbidden();

        $this->disablePermissionMiddleware();
        $this->postJson('/api/library/members', [
            'user_id' => 2147483647, 'member_number' => $number, 'membership_type_id' => $typeId,
            'active_from' => today()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $created = $this->postJson('/api/library/members', [
            'user_id' => $actor->id, 'member_number' => $number, 'membership_type_id' => $typeId,
            'active_from' => today()->toDateString(), 'active_until' => today()->addYear()->toDateString(),
        ])->assertCreated()->assertJsonPath('data.user.email', $actor->email);
        self::assertSame($created->json('data.id'), DB::table('digilib_memberships')->where('member_number', $number)->value('id'));
        $this->postJson('/api/library/members', [
            'user_id' => $this->createUser()->id, 'member_number' => $number, 'membership_type_id' => $typeId,
            'active_from' => today()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('member_number');
    }

    public function test_membership_renew_suspend_activate_and_period_validation(): void
    {
        $memberId = $this->membership('active', today()->subDay(), today()->addDays(5));
        app(SuspendMembershipAction::class)->execute($memberId, ['reason' => 'discipline'], (string) $this->actorId());
        self::assertSame('suspended', DB::table('digilib_memberships')->where('id', $memberId)->value('status'));
        app(ActivateMembershipAction::class)->execute($memberId, [], (string) $this->actorId());
        $renewed = app(RenewMembershipAction::class)->execute($memberId, ['days' => 30], (string) $this->actorId());
        self::assertSame('active', $renewed->status);
        self::assertTrue($renewed->active_until->greaterThan(today()->addDays(25)));

        $future = $this->membership('inactive', today()->addDay(), today()->addMonth());
        $this->expectException(BusinessRuleException::class);
        app(ActivateMembershipAction::class)->execute($future, [], (string) $this->actorId());
    }

    public function test_borrow_single_and_multiple_items_creates_loans_events_due_dates_and_status(): void
    {
        Event::fake([LibraryItemBorrowed::class]);
        $memberId = $this->membership();
        [$first, $second] = [$this->item(), $this->item()];
        $actorId = $this->actorId();
        $loans = app(LibraryCirculationService::class)->borrow($memberId, [$second, $first], [], $actorId);
        self::assertCount(2, $loans);
        self::assertSame([$first, $second], $loans->pluck('item_id')->sort()->values()->all());
        self::assertSame(2, DB::table('digilib_loan_events')->whereIn('loan_id', $loans->pluck('id'))->where('event_type', 'borrowed')->count());
        self::assertTrue($loans->every(fn ($loan) => $loan->due_at->equalTo($loan->loaned_at->copy()->addDays($loan->loanPolicy->loan_days))));
        $loanedStatus = DB::table('digilib_item_statuses')->where('code', 'LOANED')->value('id');
        self::assertSame(2, DB::table('digilib_items')->whereIn('id', [$first, $second])->where('item_status_id', $loanedStatus)->count());
        $audit = $this->latestMongoDocumentByKey('audit_events', ['action' => 'library.loan.borrowed']);
        self::assertNotNull($audit);
        self::assertSame((string) $actorId, data_get($audit, 'actor.id'));
        self::assertSame($memberId, data_get($audit, 'metadata.membership_id'));
        self::assertContains(data_get($audit, 'metadata.item_id'), [$first, $second]);
        self::assertNotNull(data_get($audit, 'metadata.loan_id'));
        self::assertNotNull($audit['correlation_id'] ?? null);
        Event::assertDispatchedTimes(LibraryItemBorrowed::class, 2);
        Event::assertDispatched(
            LibraryItemBorrowed::class,
            fn (LibraryItemBorrowed $event): bool => $loans->pluck('id')->contains($event->loanId)
        );
    }

    public function test_inactive_expired_suspended_unavailable_and_missing_policy_are_rejected(): void
    {
        foreach (['inactive', 'expired', 'suspended'] as $status) {
            try {
                app(LibraryCirculationService::class)->borrow($this->membership($status), [$this->item()], [], $this->actorId());
                self::fail("{$status} membership should fail");
            } catch (BusinessRuleException $exception) {
                self::assertContains($exception->errorCode(), ['MEMBERSHIP_NOT_ACTIVE', 'MEMBERSHIP_EXPIRED', 'MEMBERSHIP_SUSPENDED']);
            }
        }
        $unavailable = $this->item('DAMAGED');
        try {
            app(LibraryCirculationService::class)->borrow($this->membership(), [$unavailable], [], $this->actorId());
            self::fail('Unavailable item should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('ITEM_NOT_AVAILABLE', $exception->errorCode());
        }

        DB::table('digilib_loan_policies')->update(['is_active' => false]);
        try {
            app(LibraryCirculationService::class)->borrow($this->membership(), [$this->item()], [], $this->actorId());
            self::fail('Missing policy should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('LOAN_POLICY_NOT_FOUND', $exception->errorCode());
        }
    }

    public function test_membership_remains_borrowable_through_its_active_until_date(): void
    {
        $loans = app(LibraryCirculationService::class)->borrow(
            $this->membership('active', today()->subMonth(), today()),
            [$this->item()],
            [],
            $this->actorId(),
        );

        self::assertCount(1, $loans);
        self::assertSame('active', $loans->first()->status);
    }

    public function test_policy_scoped_and_global_borrowing_limits_are_enforced(): void
    {
        $memberId = $this->membership();
        $policyId = DB::table('digilib_loan_policies')->where('membership_type_id', $this->studentTypeId())->whereNull('collection_type_id')->value('id');
        DB::table('digilib_loan_policies')->where('id', $policyId)->update(['max_items' => 1]);
        try {
            app(LibraryCirculationService::class)->borrow($memberId, [$this->item(null), $this->item(null)], [], $this->actorId());
            self::fail('Scoped limit should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('BORROWING_LIMIT_EXCEEDED', $exception->errorCode());
        }

        DB::table('digilib_memberships')->where('id', $memberId)->update(['borrowing_limit_override' => 1]);
        try {
            app(LibraryCirculationService::class)->borrow($memberId, [$this->item(), $this->item()], [], $this->actorId());
            self::fail('Global limit should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('BORROWING_LIMIT_EXCEEDED', $exception->errorCode());
        }
    }

    public function test_active_item_unique_index_maps_duplicate_to_domain_conflict(): void
    {
        $memberId = $this->membership();
        $itemId = $this->item();
        app(LibraryCirculationService::class)->borrow($memberId, [$itemId], [], $this->actorId());
        try {
            app(LibraryCirculationService::class)->borrow($this->membership(), [$itemId], [], $this->actorId());
            self::fail('Second borrow should fail');
        } catch (ConflictException $exception) {
            self::assertSame('ITEM_ALREADY_BORROWED', $exception->errorCode());
        }
        self::assertSame(1, DB::table('digilib_loans')->where('item_id', $itemId)->whereIn('status', ['active', 'overdue'])->count());

        $this->expectException(QueryException::class);
        DB::table('digilib_loans')->insert(['membership_id' => $memberId, 'item_id' => $itemId, 'loan_policy_id' => DB::table('digilib_loans')->where('item_id', $itemId)->value('loan_policy_id'), 'loaned_at' => now(), 'due_at' => now()->addDay(), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_return_active_and_overdue_is_idempotent_and_rejects_no_active_loan(): void
    {
        $itemId = $this->item();
        $loan = app(LibraryCirculationService::class)->borrow($this->membership(), [$itemId], [], $this->actorId())->first();
        DB::table('digilib_loans')->where('id', $loan->id)->update([
            'loaned_at' => now()->subDays(10),
            'due_at' => now()->subDays(3),
            'status' => 'overdue',
        ]);
        $barcode = DB::table('digilib_items')->where('id', $itemId)->value('barcode');
        $returned = app(LibraryCirculationService::class)->returnItems([$barcode], $this->actorId())->first();
        self::assertSame('returned', $returned->status);
        self::assertNotNull($returned->returned_at);
        self::assertSame(1, DB::table('digilib_loan_events')->where('loan_id', $loan->id)->where('event_type', 'returned')->count());
        app(LibraryCirculationService::class)->returnItems([$barcode], $this->actorId());
        self::assertSame(1, DB::table('digilib_loan_events')->where('loan_id', $loan->id)->where('event_type', 'returned')->count());

        try {
            app(LibraryCirculationService::class)->returnItems([DB::table('digilib_items')->where('id', $this->item())->value('barcode')], $this->actorId());
            self::fail('No active loan should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('LOAN_NOT_ACTIVE', $exception->errorCode());
        }

        try {
            app(LibraryCirculationService::class)->returnItems(['UNKNOWN-'.Str::random(8)], $this->actorId());
            self::fail('Unknown barcode should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('ITEM_NOT_FOUND', $exception->errorCode());
        }
    }

    public function test_renew_success_and_failures(): void
    {
        $memberId = $this->membership();
        $loan = app(LibraryCirculationService::class)->borrow($memberId, [$this->item()], [], $this->actorId())->first();
        $previous = $loan->due_at->copy();
        $renewed = app(LibraryCirculationService::class)->renew($loan->id, $this->actorId());
        self::assertSame(1, $renewed->renewal_count);
        self::assertTrue($renewed->due_at->greaterThan($previous));
        self::assertSame('renewed', DB::table('digilib_loan_events')->where('loan_id', $loan->id)->latest('id')->value('event_type'));
        DB::table('digilib_loans')->where('id', $loan->id)->update(['renewal_count' => $renewed->loanPolicy->max_renewals]);
        try {
            app(LibraryCirculationService::class)->renew($loan->id, $this->actorId());
            self::fail('Max renewal should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('MAX_RENEWALS_REACHED', $exception->errorCode());
        }
        DB::table('digilib_memberships')->where('id', $memberId)->update(['status' => 'suspended']);
        try {
            app(LibraryCirculationService::class)->renew($loan->id, $this->actorId());
            self::fail('Suspended member should fail');
        } catch (BusinessRuleException $exception) {
            self::assertSame('MEMBERSHIP_SUSPENDED', $exception->errorCode());
        }

        foreach (['inactive', 'expired'] as $status) {
            $blockedMemberId = $this->membership();
            $blockedLoan = app(LibraryCirculationService::class)->borrow($blockedMemberId, [$this->item()], [], $this->actorId())->first();
            DB::table('digilib_memberships')->where('id', $blockedMemberId)->update(['status' => $status]);
            try {
                app(LibraryCirculationService::class)->renew($blockedLoan->id, $this->actorId());
                self::fail("{$status} member should not renew");
            } catch (BusinessRuleException $exception) {
                self::assertSame($status === 'expired' ? 'MEMBERSHIP_EXPIRED' : 'MEMBERSHIP_NOT_ACTIVE', $exception->errorCode());
            }
        }
    }

    public function test_loan_filters_and_overdue_projection_match_contract(): void
    {
        $memberId = $this->membership();
        $itemId = $this->item();
        $loan = app(LibraryCirculationService::class)->borrow($memberId, [$itemId], [], $this->actorId())->first();
        DB::table('digilib_loans')->where('id', $loan->id)->update([
            'loaned_at' => now()->subDays(9),
            'due_at' => now()->subDays(2),
            'status' => 'overdue',
        ]);
        $result = app(GetDigilibLoansListQuery::class)->execute(new IndexDigilibLoanData(filters: [
            'user_id' => DB::table('digilib_memberships')->where('id', $memberId)->value('user_id'),
            'bibliography_id' => DB::table('digilib_items')->where('id', $itemId)->value('bibliography_id'),
            'barcode' => DB::table('digilib_items')->where('id', $itemId)->value('barcode'),
            'overdue_only' => true,
        ]));
        self::assertSame([$loan->id], collect($result->items())->pluck('id')->all());

        DB::table('digilib_loan_policies')->where('id', $loan->loan_policy_id)->update(['grace_days' => 5]);
        $withinGrace = app(GetDigilibLoansListQuery::class)->execute(new IndexDigilibLoanData(filters: ['overdue_only' => true]));
        self::assertNotContains($loan->id, collect($withinGrace->items())->pluck('id')->all());
    }

    private function studentTypeId(): int
    {
        return (int) DB::table('digilib_membership_types')->where('code', 'STUDENT')->value('id');
    }

    private function actorId(): int
    {
        return (int) $this->createUser()->id;
    }

    private function membership(string $status = 'active', mixed $from = null, mixed $until = null): int
    {
        return (int) DB::table('digilib_memberships')->insertGetId(['user_id' => $this->createUser()->id, 'member_number' => 'MEM-'.Str::upper(Str::random(12)), 'membership_type_id' => $this->studentTypeId(), 'active_from' => ($from ?? today()->subDay())->toDateString(), 'active_until' => ($until ?? today()->addYear())->toDateString(), 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function item(?string $statusCode = 'AVAILABLE'): int
    {
        $bibliographyId = DB::table('digilib_bibliographies')->insertGetId(['title' => 'Book '.Str::random(8), 'material_type_id' => DB::table('digilib_material_types')->where('code', 'BOOK')->value('id'), 'created_at' => now(), 'updated_at' => now()]);

        return (int) DB::table('digilib_items')->insertGetId(['bibliography_id' => $bibliographyId, 'barcode' => 'BC-'.Str::upper(Str::random(12)), 'collection_type_id' => $statusCode === null ? null : DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'), 'item_status_id' => DB::table('digilib_item_statuses')->where('code', $statusCode ?? 'AVAILABLE')->value('id'), 'created_at' => now(), 'updated_at' => now()]);
    }
}
