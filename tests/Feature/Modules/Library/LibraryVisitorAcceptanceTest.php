<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryVisitorAcceptanceTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
        $this->disablePermissionMiddleware();
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_visitor_routes_use_explicit_permissions(): void
    {
        foreach ([
            'library.visitor.rooms.index' => 'library.visitors.rooms.view',
            'library.visitor.rooms.store' => 'library.visitors.rooms.manage',
            'library.visitor.visits.index' => 'library.visitors.visits.view',
            'library.visitor.visits.check-in' => 'library.visitors.checkin',
            'library.visitor.visits.check-out' => 'library.visitors.checkout',
        ] as $routeName => $permission) {
            $route = Route::getRoutes()->getByName($routeName);
            self::assertNotNull($route, $routeName);
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
        }
    }

    public function test_member_fast_check_in_is_idempotent_and_can_check_out(): void
    {
        $roomId = $this->room();
        $member = $this->createUser();
        $membershipId = DB::table('digilib_memberships')->insertGetId([
            'public_id' => (string) Str::uuid(),
            'user_id' => $member->getAuthIdentifier(),
            'member_number' => 'LIB-'.Str::upper(Str::random(10)),
            'membership_type_id' => DB::table('digilib_membership_types')->where('code', 'STUDENT')->value('id'),
            'active_from' => today(),
            'active_until' => today()->addYear(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $memberNumber = DB::table('digilib_memberships')->where('id', $membershipId)->value('member_number');

        $created = $this->postJson('/api/library/visitor/visits/check-in', [
            'visitor_room_id' => $roomId,
            'visitor_identifier' => $memberNumber,
            'checkin_method' => 'barcode',
            'purpose' => 'Membaca koleksi tugas akhir',
            'membership_id' => $membershipId,
        ])->assertUnprocessable()->assertJsonValidationErrors('membership_id');

        $created = $this->postJson('/api/library/visitor/visits/check-in', [
            'visitor_room_id' => $roomId,
            'visitor_identifier' => $memberNumber,
            'checkin_method' => 'barcode',
            'purpose' => 'Membaca koleksi tugas akhir',
        ])->assertCreated()
            ->assertJsonPath('data.membership_id', $membershipId)
            ->assertJsonPath('data.visitor_identifier', $memberNumber)
            ->assertJsonPath('data.purpose', 'Membaca koleksi tugas akhir');

        $visitId = (int) $created->json('data.id');
        $this->postJson('/api/library/visitor/visits/check-in', [
            'visitor_room_id' => $roomId,
            'visitor_identifier' => $memberNumber,
            'checkin_method' => 'barcode',
        ])->assertCreated()->assertJsonPath('data.id', $visitId);
        self::assertSame(1, DB::table('digilib_visits')->where('visitor_room_id', $roomId)->where('membership_id', $membershipId)->count());

        $this->postJson("/api/library/visitor/visits/{$visitId}/check-out")
            ->assertOk()
            ->assertJsonPath('data.id', $visitId);
        self::assertNotNull(DB::table('digilib_visits')->where('id', $visitId)->value('checked_out_at'));
    }

    public function test_guest_requires_name_or_identifier(): void
    {
        $roomId = $this->room();
        $this->postJson('/api/library/visitor/visits/check-in', ['visitor_room_id' => $roomId])
            ->assertUnprocessable()->assertJsonValidationErrors(['visitor_identifier', 'visitor_name']);

        $this->postJson('/api/library/visitor/visits/check-in', [
            'visitor_room_id' => $roomId,
            'visitor_name' => 'Tamu Seminar Nasional',
            'checkin_method' => 'manual',
        ])->assertCreated()->assertJsonPath('data.visitor_name', 'Tamu Seminar Nasional');
    }

    private function room(): int
    {
        return (int) DB::table('digilib_visitor_rooms')->insertGetId([
            'code' => 'ROOM-'.Str::upper(Str::random(6)),
            'name' => 'Ruang Baca Utama',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
