<?php

namespace Tests\Feature\Modules\Library;

use App\Core\Application\Exceptions\BusinessRuleException;
use App\Core\Application\Exceptions\ConflictException;
use App\Modules\Library\Application\Services\Circulation\LibraryCirculationService;
use App\Modules\Library\Application\Services\Fine\FineCalculator;
use App\Modules\Library\Application\Services\Fine\LibraryFineService;
use App\Modules\Library\Application\Services\Reservation\LibraryReservationService;
use App\Modules\Library\Domain\Contracts\Finance\LibraryFineBillingGateway;
use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use App\Modules\Library\Infrastructure\Eloquent\Circulation\DigilibLoans;
use App\Modules\Library\Infrastructure\Eloquent\Fine\DigilibFines;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryPhaseThreeTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false, 'library.finance_auto_publish' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
    }

    public function test_phase_three_routes_schema_permissions_and_legacy_columns(): void
    {
        $expected = [
            'library.reservations.index' => 'library.reservations.view',
            'library.reservations.show' => 'library.reservations.view',
            'library.fines.index' => 'library.fines.view', 'library.fines.show' => 'library.fines.view', 'library.fines.waive' => 'library.fines.waive',
            'library.fines.cancel' => 'library.fines.cancel', 'library.fines.publish' => 'library.finance.publish_fine',
        ];
        foreach ($expected as $name => $permission) {
            $route = Route::getRoutes()->getByName($name);
            self::assertNotNull($route);
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
        }
        self::assertNotContains('permission:library.reservations.create', Route::getRoutes()->getByName('library.reservations.store')->gatherMiddleware());
        self::assertNotContains('permission:library.reservations.cancel', Route::getRoutes()->getByName('library.reservations.cancel')->gatherMiddleware());
        self::assertTrue(Schema::hasTable('digilib_reservations'));
        self::assertTrue(Schema::hasTable('digilib_fines'));
        self::assertTrue(Schema::hasColumn('digilib_memberships', 'legacy_source_id'));
        self::assertTrue(Schema::hasColumn('digilib_loans', 'legacy_source_id'));
        self::assertSame(9, DB::table('iam_permissions')->whereIn('name', array_values([
            'library.reservations.view', 'library.reservations.create', 'library.reservations.manage', 'library.reservations.cancel',
            'library.fines.view', 'library.fines.assess', 'library.fines.waive', 'library.fines.cancel', 'library.finance.publish_fine',
        ]))->count());
    }

    public function test_fifo_queue_duplicate_guard_ready_cancel_and_expiry_are_idempotent(): void
    {
        [$bibliography,$item] = $this->bookAndItem('LOANED');
        $service = app(LibraryReservationService::class);
        $first = $service->create($this->membership(), $bibliography, null, $this->actorId(), null);
        $second = $service->create($this->membership(), $bibliography, null, $this->actorId(), null);
        try {
            $service->create($first->membership_id, $bibliography, null, $this->actorId(), null);
            self::fail('duplicate expected');
        } catch (ConflictException $e) {
            self::assertSame('RESERVATION_ALREADY_EXISTS', $e->errorCode());
        }
        DB::table('digilib_items')->where('id', $item)->update(['item_status_id' => $this->itemStatusId('AVAILABLE')]);
        $ready = $service->processQueue($bibliography, $item);
        self::assertSame($first->id, $ready?->id);
        self::assertSame('ready', $ready?->status);
        self::assertSame($this->itemStatusId('RESERVED'), DB::table('digilib_items')->where('id', $item)->value('item_status_id'));
        $service->cancel($first->id, $this->actorId(), 'Tidak diperlukan');
        self::assertSame('cancelled', DB::table('digilib_reservations')->where('id', $first->id)->value('status'));
        $service->processQueue($bibliography, $item);
        DB::table('digilib_reservations')->where('id', $second->id)->update(['expires_at' => now()->subMinute()]);
        self::assertSame(1, $service->expireReady());
        self::assertSame(0, $service->expireReady());
        self::assertSame('expired', DB::table('digilib_reservations')->where('id', $second->id)->value('status'));
    }

    public function test_reserved_item_only_owner_can_borrow_and_borrow_fulfils_reservation(): void
    {
        [$bibliography,$item] = $this->bookAndItem('AVAILABLE');
        $owner = $this->membership();
        $other = $this->membership();
        $reservations = app(LibraryReservationService::class);
        $reservation = $reservations->create($owner, $bibliography, $item, $this->actorId(), null);
        $reservations->processQueue($bibliography, $item);
        try {
            app(LibraryCirculationService::class)->borrow($other, [$item], [], $this->actorId());
            self::fail('owner guard expected');
        } catch (BusinessRuleException $e) {
            self::assertSame('ITEM_RESERVED_FOR_ANOTHER_MEMBER', $e->errorCode());
        }
        $loan = app(LibraryCirculationService::class)->borrow($owner, [$item], [], $this->actorId())->first();
        self::assertNotNull($loan);
        self::assertSame('fulfilled', DB::table('digilib_reservations')->where('id', $reservation->id)->value('status'));
    }

    public function test_return_assesses_one_overdue_fine_and_finance_publication_is_idempotent(): void
    {
        [$bibliography,$item] = $this->bookAndItem('AVAILABLE');
        $member = $this->membership();
        DB::table('digilib_loan_policies')->where('membership_type_id', $this->studentType())->update(['fine_per_day' => 2500, 'grace_days' => 1]);
        $loan = app(LibraryCirculationService::class)->borrow($member, [$item], [], $this->actorId())->first();
        DB::table('digilib_loans')->where('id', $loan->id)->update(['loaned_at' => now()->subDays(10), 'due_at' => now()->subDays(4), 'status' => 'overdue']);
        $barcode = DB::table('digilib_items')->where('id', $item)->value('barcode');
        app(LibraryCirculationService::class)->returnItems([$barcode], $this->actorId());
        $fine = DigilibFines::query()->where('loan_id', $loan->id)->firstOrFail();
        self::assertSame('7500.00', (string) $fine->amount);
        app(LibraryFineService::class)->assessForReturnedLoan(DigilibLoans::query()->with('loanPolicy')->findOrFail($loan->id), $this->actorId());
        self::assertSame(1, DigilibFines::query()->where('loan_id', $loan->id)->count());
        $baselineTransactionLevel = DB::transactionLevel();
        $gateway = new class($baselineTransactionLevel) implements LibraryFineBillingGateway
        {
            public int $calls = 0;

            public array $keys = [];

            public array $transactionLevels = [];

            public function __construct(private readonly int $expectedTransactionLevel) {}

            public function publish(int $fineId, string $idempotencyKey, int $membershipId, string $amount, string $description): array
            {
                $this->calls++;
                $this->keys[] = $idempotencyKey;
                $this->transactionLevels[] = DB::transactionLevel();

                return ['reference_type' => 'student-bill', 'reference_id' => 'LIB-'.$fineId];
            }
        };
        $this->app->instance(LibraryFineBillingGateway::class, $gateway);
        $service = $this->app->make(LibraryFineService::class);
        self::assertSame('billed', $service->publish($fine->id)->status);
        self::assertSame('billed', $service->publish($fine->id)->status);
        self::assertSame(1, $gateway->calls);
        self::assertSame(['library-fine:'.$fine->id], $gateway->keys);
        self::assertSame([$baselineTransactionLevel], $gateway->transactionLevels);
        $service->markPaid('student-bill', 'LIB-'.$fine->id, now());
        self::assertSame('paid', $fine->fresh()->status);
        self::assertNotNull($fine->fresh()->settled_at);
    }

    public function test_fine_calculation_and_reason_validation_contract(): void
    {
        $result = app(FineCalculator::class)->calculate(CarbonImmutable::parse('2026-08-01'), CarbonImmutable::parse('2026-08-06'), 2, '1500');
        self::assertSame(['rawOverdueDays' => 5, 'graceDays' => 2, 'billableDays' => 3, 'finePerDay' => '1500.00', 'amount' => '4500.00'], $result->toArray());
        $this->disablePermissionMiddleware();
        $actor = $this->createUser();
        $this->actingAs($actor, 'api')->postJson('/api/library/fines/999999/waive', [])->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_fine_waive_cancel_and_unavailable_finance_have_stable_transitions(): void
    {
        $member = $this->membership();
        $waived = DigilibFines::query()->create(['membership_id' => $member, 'fine_type' => 'manual', 'amount' => 1000, 'status' => 'outstanding', 'assessed_at' => now()]);
        $cancelled = DigilibFines::query()->create(['membership_id' => $member, 'fine_type' => 'manual', 'amount' => 2000, 'status' => 'outstanding', 'assessed_at' => now()]);
        $service = app(LibraryFineService::class);
        self::assertSame('waived', $service->changeStatus($waived->id, 'waived', 'Disetujui kepala perpustakaan', $this->actorId())->status);
        self::assertSame('cancelled', $service->changeStatus($cancelled->id, 'cancelled', 'Kesalahan input', $this->actorId())->status);
        try {
            $service->publish($waived->id);
            self::fail('Settled fine must not be published.');
        } catch (BusinessRuleException $exception) {
            self::assertSame('FINE_NOT_OUTSTANDING', $exception->errorCode());
        }

        $outstanding = DigilibFines::query()->create(['membership_id' => $member, 'fine_type' => 'manual', 'amount' => 3000, 'status' => 'outstanding', 'assessed_at' => now()]);
        try {
            $service->publish($outstanding->id);
            self::fail('Unavailable Finance adapter must fail safely.');
        } catch (BusinessRuleException $exception) {
            self::assertSame('FINANCE_BILLING_FAILED', $exception->errorCode());
            self::assertSame('outstanding', $outstanding->fresh()->status);
        }
    }

    private function membership(): int
    {
        return (int) DB::table('digilib_memberships')->insertGetId(['user_id' => $this->createUser()->id, 'member_number' => 'P3-'.Str::upper(Str::random(10)), 'membership_type_id' => $this->studentType(), 'active_from' => today()->subDay(), 'active_until' => today()->addYear(), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function actorId(): int
    {
        return (int) $this->createUser()->id;
    }

    private function studentType(): int
    {
        return (int) DB::table('digilib_membership_types')->where('code', 'STUDENT')->value('id');
    }

    private function itemStatusId(string $code): int
    {
        return (int) DB::table('digilib_item_statuses')->where('code', $code)->value('id');
    }

    private function bookAndItem(string $status): array
    {
        $b = (int) DB::table('digilib_bibliographies')->insertGetId(['title' => 'Phase 3 '.Str::random(8), 'material_type_id' => DB::table('digilib_material_types')->where('code', 'BOOK')->value('id'), 'created_at' => now(), 'updated_at' => now()]);
        $i = (int) DB::table('digilib_items')->insertGetId(['bibliography_id' => $b, 'barcode' => 'P3-BC-'.Str::upper(Str::random(10)), 'collection_type_id' => DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'), 'item_status_id' => $this->itemStatusId($status), 'created_at' => now(), 'updated_at' => now()]);

        return [$b, $i];
    }
}
