<?php

namespace Tests\Feature\Modules\Library;

use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use App\Modules\Library\Infrastructure\Eloquent\Reservation\DigilibReservations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class LibraryPhaseFourTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->seed(LibraryDatabaseSeeder::class);
    }

    public function test_public_catalog_search_excludes_hidden_titles_and_computes_live_availability(): void
    {
        $member = $this->membershipFor($this->createUser()->id);
        [$visibleId, $visiblePublicId, $itemId] = $this->bookAndItem('Algoritma Nusantara', true, 'AVAILABLE');
        $this->bookAndItem('Algoritma Tersembunyi', false, 'AVAILABLE');
        $this->loan($member, $itemId, 'active');

        $response = $this->getJson('/api/public/library/search?keyword=Algoritma&sort=relevance')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.public_id', $visiblePublicId)
            ->assertJsonPath('data.0.availability.total_items', 1)
            ->assertJsonPath('data.0.availability.available_items', 0)
            ->assertJsonPath('data.0.availability.borrowed_items', 1);

        self::assertSame($visibleId, DB::table('digilib_items')->where('id', $itemId)->value('bibliography_id'));
        $response->assertJsonMissing(['title' => 'Algoritma Tersembunyi']);
    }

    public function test_public_detail_exposes_only_public_metadata_and_returns_not_found_for_hidden_title(): void
    {
        [$id, $publicId] = $this->bookAndItem('Arsitektur Perpustakaan', true, 'AVAILABLE');
        DB::table('digilib_bibliographies')->where('id', $id)->update([
            'cover_object_key' => 'private/library/secret-cover.jpg',
            'notes' => 'Catatan internal',
        ]);
        [, $hiddenPublicId] = $this->bookAndItem('Katalog Internal', false, 'AVAILABLE');

        $this->getJson('/api/public/library/catalog/'.$publicId)
            ->assertOk()
            ->assertJsonPath('data.public_id', $publicId)
            ->assertJsonPath('data.cover_url', null)
            ->assertJsonMissingPath('data.id')
            ->assertJsonMissingPath('data.cover_object_key')
            ->assertJsonMissingPath('data.notes')
            ->assertJsonMissingPath('data.created_by');

        $this->getJson('/api/public/library/catalog/'.$hiddenPublicId)->assertNotFound();
    }

    public function test_member_endpoints_are_authenticated_and_strictly_scoped_to_the_current_user(): void
    {
        $this->getJson('/api/library/me')->assertUnauthorized();

        $owner = $this->createUser();
        $other = $this->createUser();
        $ownerMembership = $this->membershipFor($owner->id);
        $otherMembership = $this->membershipFor($other->id);
        [, $ownerBookPublicId, $ownerItem] = $this->bookAndItem('Pinjaman Milik Saya', true, 'AVAILABLE');
        [, , $otherItem] = $this->bookAndItem('Pinjaman Pengguna Lain', true, 'AVAILABLE');
        $this->loan($ownerMembership, $ownerItem, 'active');
        $this->loan($otherMembership, $otherItem, 'active');

        $this->actingAs($owner, 'api')->getJson('/api/library/me/loans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.catalog_public_id', $ownerBookPublicId)
            ->assertJsonMissing(['title' => 'Pinjaman Pengguna Lain'])
            ->assertJsonMissingPath('data.0.membership_id')
            ->assertJsonMissingPath('data.0.item_id');
    }

    public function test_member_can_bookmark_reserve_and_cancel_with_public_identifiers_only(): void
    {
        $owner = $this->createUser();
        $other = $this->createUser();
        $this->membershipFor($owner->id);
        $this->membershipFor($other->id);
        [, $bookPublicId] = $this->bookAndItem('Judul untuk Reservasi', true, 'LOANED');

        $this->actingAs($owner, 'api')->postJson('/api/library/me/bookmarks/'.$bookPublicId)
            ->assertCreated()
            ->assertJsonPath('data.bookmarked', true);
        $this->postJson('/api/library/me/bookmarks/'.$bookPublicId)->assertCreated();
        self::assertSame(1, DB::table('digilib_bookmarks')->where('user_id', $owner->id)->count());

        $created = $this->postJson('/api/library/reservations', ['bibliography_public_id' => $bookPublicId])
            ->assertCreated()
            ->assertJsonPath('data.bibliography.title', 'Judul untuk Reservasi');
        $reservationPublicId = (string) $created->json('data.public_id');
        self::assertTrue(Str::isUuid($reservationPublicId));

        $this->actingAs($other, 'api')->postJson('/api/library/reservations/'.$reservationPublicId.'/cancel', ['reason' => 'Bukan milik saya'])
            ->assertForbidden();

        $this->actingAs($owner, 'api')->postJson('/api/library/reservations/'.$reservationPublicId.'/cancel', ['reason' => 'Tidak diperlukan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        self::assertSame('cancelled', DigilibReservations::query()->where('public_id', $reservationPublicId)->value('status'));
    }

    public function test_member_cannot_reserve_a_title_that_is_currently_available(): void
    {
        $owner = $this->createUser();
        $this->membershipFor($owner->id);
        [, $bookPublicId] = $this->bookAndItem('Judul yang Masih Tersedia', true, 'AVAILABLE');

        $this->actingAs($owner, 'api')
            ->postJson('/api/library/reservations', ['bibliography_public_id' => $bookPublicId])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'RESERVATION_NOT_ELIGIBLE');

        self::assertSame(0, DigilibReservations::query()->count());
    }

    private function membershipFor(int $userId): int
    {
        return (int) DB::table('digilib_memberships')->insertGetId([
            'public_id' => (string) Str::uuid(),
            'user_id' => $userId,
            'member_number' => 'P4-'.Str::upper(Str::random(10)),
            'membership_type_id' => DB::table('digilib_membership_types')->where('code', 'STUDENT')->value('id'),
            'active_from' => today()->subDay(),
            'active_until' => today()->addYear(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function bookAndItem(string $title, bool $visible, string $status): array
    {
        $bibliographyId = (int) DB::table('digilib_bibliographies')->insertGetId([
            'title' => $title,
            'material_type_id' => DB::table('digilib_material_types')->where('code', 'BOOK')->value('id'),
            'is_opac_visible' => $visible,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $publicId = (string) DB::table('digilib_bibliographies')->where('id', $bibliographyId)->value('public_id');
        $itemId = (int) DB::table('digilib_items')->insertGetId([
            'bibliography_id' => $bibliographyId,
            'barcode' => 'P4-BC-'.Str::upper(Str::random(10)),
            'collection_type_id' => DB::table('digilib_collection_types')->where('code', 'GENERAL')->value('id'),
            'item_status_id' => DB::table('digilib_item_statuses')->where('code', $status)->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$bibliographyId, $publicId, $itemId];
    }

    private function loan(int $membershipId, int $itemId, string $status): int
    {
        return (int) DB::table('digilib_loans')->insertGetId([
            'public_id' => (string) Str::uuid(),
            'membership_id' => $membershipId,
            'item_id' => $itemId,
            'loaned_at' => now()->subDay(),
            'due_at' => now()->addWeek(),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
