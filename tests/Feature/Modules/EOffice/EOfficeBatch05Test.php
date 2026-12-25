<?php

namespace Tests\Feature\Modules\EOffice;

use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch05Test extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_numbering_scheme_crud_validates_tokens_enums_and_system_fields(): void
    {
        $typeId = $this->documentType();
        $this->postJson('/api/eoffice/settings/numbering-schemes', [
            'code' => 'bad-'.Str::lower(Str::random(6)), 'name' => 'Bad', 'document_type_id' => $typeId,
            'pattern' => '{{SEQ}}/{{UNSAFE_SQL}}', 'reset_period' => 'daily',
        ])->assertUnprocessable();
        $created = $this->postJson('/api/eoffice/settings/numbering-schemes', [
            'code' => 'scheme-'.Str::lower(Str::random(6)), 'name' => 'Official Number', 'document_type_id' => $typeId,
            'pattern' => '{{SEQ}}/{{DOC_TYPE}}/{{ROMAN_MONTH}}/{{YEAR}}', 'reset_period' => 'yearly',
            'counter_scope' => 'document_type', 'padding' => 5, 'start_number' => 10, 'created_by' => 999999,
        ])->assertUnprocessable();
        $created = $this->postJson('/api/eoffice/settings/numbering-schemes', [
            'code' => 'scheme-'.Str::lower(Str::random(6)), 'name' => 'Official Number', 'document_type_id' => $typeId,
            'pattern' => '{{SEQ}}/{{DOC_TYPE}}/{{ROMAN_MONTH}}/{{YEAR}}', 'reset_period' => 'yearly',
            'counter_scope' => 'document_type', 'padding' => 5, 'start_number' => 10,
        ])->assertCreated();
        $id = (int) $created->json('data.id');
        $this->getJson("/api/eoffice/settings/numbering-schemes/{$id}")->assertOk();
        $this->putJson("/api/eoffice/settings/numbering-schemes/{$id}", ['name' => 'Updated'])->assertOk()
            ->assertJsonPath('data.name', 'Updated');
        $this->deleteJson("/api/eoffice/settings/numbering-schemes/{$id}")->assertOk();
        $this->assertSoftDeleted('eoffice_numbering_schemes', ['id' => $id]);
    }

    public function test_reserve_finalize_and_void_are_idempotent_and_keep_ledger_and_counter(): void
    {
        [$documentId, $schemeId] = $this->numberedFixture('institution', 'yearly', '2026-08-14');
        $reserved = $this->postJson("/api/eoffice/documents/{$documentId}/number/reserve")
            ->assertOk()->assertJsonPath('data.status', 'reserved');
        $number = (string) $reserved->json('data.formatted_number');
        $ledgerId = (int) $reserved->json('data.id');
        $this->postJson("/api/eoffice/documents/{$documentId}/number/reserve")
            ->assertOk()->assertJsonPath('data.id', $ledgerId)->assertJsonPath('data.formatted_number', $number);
        self::assertSame(1, DB::table('eoffice_document_numbers')->where('document_id', $documentId)->count());

        $this->postJson("/api/eoffice/documents/{$documentId}/number/finalize")
            ->assertOk()->assertJsonPath('data.status', 'finalized');
        $this->postJson("/api/eoffice/documents/{$documentId}/number/finalize")
            ->assertOk()->assertJsonPath('data.id', $ledgerId);
        self::assertSame('numbered', DB::table('eoffice_documents')->where('id', $documentId)->value('status'));

        $this->postJson("/api/eoffice/documents/{$documentId}/number/void")->assertUnprocessable();
        $counterBefore = (int) DB::table('eoffice_number_counters')->where('scheme_id', $schemeId)->value('last_number');
        $this->postJson("/api/eoffice/documents/{$documentId}/number/void", ['reason' => 'Administrative correction'])
            ->assertOk()->assertJsonPath('data.status', 'void')->assertJsonPath('data.void_reason', 'Administrative correction');
        self::assertSame($counterBefore, (int) DB::table('eoffice_number_counters')->where('scheme_id', $schemeId)->value('last_number'));
        $this->assertDatabaseHas('eoffice_document_numbers', ['id' => $ledgerId, 'status' => 'void', 'formatted_number' => $number]);
        self::assertNull(DB::table('eoffice_documents')->where('id', $documentId)->value('document_number'));

        $new = $this->postJson("/api/eoffice/documents/{$documentId}/number/reserve")->assertOk();
        self::assertSame($counterBefore + 1, (int) $new->json('data.sequence_number'));
        self::assertSame(2, DB::table('eoffice_document_numbers')->where('document_id', $documentId)->count());
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.number.reserved']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.number.finalized']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.number.voided']));
    }

    public function test_reset_period_and_all_counter_scopes_are_resolved_by_postgresql(): void
    {
        foreach ([
            ['institution', 'monthly', '2026-01-10', null, 'GLOBAL', '2026-01'],
            ['unit', 'yearly', '2027-02-10', null, 'UNIT:NONE', '2027'],
            ['document_type', 'never', '2028-03-10', null, null, 'GLOBAL'],
            ['custom', 'monthly', '2026-04-10', 'CUSTOM:A', 'CUSTOM:A', '2026-04'],
        ] as [$scope, $reset, $date, $custom, $expectedScope, $period]) {
            [$documentId] = $this->numberedFixture($scope, $reset, $date);
            $response = $this->postJson("/api/eoffice/documents/{$documentId}/number/reserve",
                $custom ? ['custom_scope_key' => $custom] : [])->assertOk()->assertJsonPath('data.period_key', $period);
            if ($expectedScope !== null) {
                $response->assertJsonPath('data.scope_key', $expectedScope);
            } else {
                self::assertStringStartsWith('DOC:', (string) $response->json('data.scope_key'));
            }
        }

        [$january, $schemeId, $typeId] = $this->numberedFixture('institution', 'monthly', '2029-01-01');
        $february = $this->document($typeId, $schemeId, '2029-02-01');
        $jan = $this->postJson("/api/eoffice/documents/{$january}/number/reserve")->assertOk();
        $feb = $this->postJson("/api/eoffice/documents/{$february}/number/reserve")->assertOk();
        self::assertSame(1, (int) $jan->json('data.sequence_number'));
        self::assertSame(1, (int) $feb->json('data.sequence_number'));
    }

    public function test_allocator_uses_atomic_database_function_and_produces_no_duplicates_under_contention_sequence(): void
    {
        [$first, $schemeId, $typeId] = $this->numberedFixture('institution', 'yearly', '2030-01-01');
        $documents = [$first];
        for ($i = 0; $i < 14; $i++) {
            $documents[] = $this->document($typeId, $schemeId, '2030-01-01');
        }
        $numbers = [];
        foreach ($documents as $documentId) {
            $numbers[] = $this->postJson("/api/eoffice/documents/{$documentId}/number/reserve")
                ->assertOk()->json('data.formatted_number');
        }
        self::assertCount(15, array_unique($numbers));
        self::assertSame(15, DB::table('eoffice_number_counters')->where('scheme_id', $schemeId)->value('last_number'));
        $definition = (string) DB::selectOne("select pg_get_functiondef(p.oid) definition from pg_proc p where p.proname='fn_eoffice_reserve_document_number'")->definition;
        self::assertStringContainsString('ON CONFLICT (scheme_id, scope_key, period_key)', $definition);
        self::assertStringContainsString('last_number + 1', $definition);
        self::assertStringNotContainsString('MAX(', strtoupper($definition));
    }

    private function numberedFixture(string $scope, string $reset, string $date): array
    {
        $typeId = $this->documentType();
        $schemeId = (int) DB::table('eoffice_numbering_schemes')->insertGetId([
            'code' => 'num-'.Str::lower(Str::random(8)), 'name' => 'Number Scheme', 'document_type_id' => $typeId,
            'pattern' => '{{SEQ}}/{{DOC_TYPE}}/{{MONTH}}/{{YEAR}}', 'reset_period' => $reset,
            'counter_scope' => $scope, 'padding' => 4, 'start_number' => 1, 'config' => '{}', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('eoffice_document_types')->where('id', $typeId)->update(['default_numbering_scheme_id' => $schemeId]);

        return [$this->document($typeId, $schemeId, $date), $schemeId, $typeId];
    }

    private function documentType(): int
    {
        return (int) DB::table('eoffice_document_types')->insertGetId(['code' => 'type-'.Str::lower(Str::random(8)),
            'name' => 'Numbered Type', 'direction' => 'outgoing', 'requires_number' => true, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function document(int $typeId, int $schemeId, string $date): string
    {
        $response = $this->postJson('/api/eoffice/documents', ['document_type_id' => $typeId, 'direction' => 'outgoing',
            'subject' => 'Numbered document '.Str::random(4), 'document_date' => $date])->assertCreated();
        $id = (string) $response->json('data.id');
        DB::table('eoffice_documents')->where('id', $id)->update(['status' => 'approved', 'numbering_scheme_id' => $schemeId]);

        return $id;
    }
}
