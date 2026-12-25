<?php

namespace Tests\Unit;

use App\Modules\IAM\Presentation\Http\Requests\StoreUserRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa\StoreMahasiswaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa\UpdateMahasiswaRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Master\BulkUpsertMPerguruanTinggiRequest;
use Superapps\OpenApiGenerator\Services\FormRequestSchemaExtractor;
use Tests\TestCase;

final class OpenApiAdvancedFormRequestSchemaExtractorTest extends TestCase
{
    public function test_it_builds_nested_bulk_item_schema(): void
    {
        $schema = app(FormRequestSchemaExtractor::class)->schema(BulkUpsertMPerguruanTinggiRequest::class);

        self::assertArrayHasKey('items', $schema['properties']);
        self::assertSame('array', $schema['properties']['items']['type']);
        self::assertSame(['items'], $schema['required']);

        $itemSchema = $schema['properties']['items']['items'];
        self::assertArrayHasKey('id', $itemSchema['properties']);
        self::assertArrayHasKey('kode', $itemSchema['properties']);
        self::assertArrayHasKey('nama_pt', $itemSchema['properties']);
        self::assertArrayHasKey('id_feeder', $itemSchema['properties']);
        self::assertSame('integer', $itemSchema['properties']['id']['type']);
        self::assertSame('m_perguruan_tinggi', $itemSchema['properties']['id']['x-laravel-exists']['table']);
    }

    public function test_it_extracts_in_exists_and_unique_rule_metadata(): void
    {
        $schema = app(FormRequestSchemaExtractor::class)->schema(StoreUserRequest::class);

        self::assertSame(['active', 'inactive', 'locked'], $schema['properties']['status']['enum']);
        self::assertSame('iam_password_policies', $schema['properties']['password_policy_id']['x-laravel-exists']['table']);
        self::assertSame('iam_roles', $schema['properties']['role_ids']['items']['x-laravel-exists']['table']);
        self::assertSame('iam_users', $schema['properties']['username']['x-laravel-unique']['table']);
        self::assertSame('iam_users', $schema['properties']['email']['x-laravel-unique']['table']);
    }

    public function test_it_extracts_exists_metadata_for_mahasiswa_program_kuliah_fields(): void
    {
        $storeSchema = app(FormRequestSchemaExtractor::class)->schema(StoreMahasiswaRequest::class);
        $updateSchema = app(FormRequestSchemaExtractor::class)->schema(UpdateMahasiswaRequest::class);

        self::assertSame('program_kuliah', $storeSchema['properties']['id_program_kuliah']['x-laravel-exists']['table']);
        self::assertSame('id', $storeSchema['properties']['id_program_kuliah']['x-laravel-exists']['column']);
        self::assertSame('m_status_mahasiswa', $storeSchema['properties']['id_status_mahasiswa']['x-laravel-exists']['table']);

        self::assertSame('program_kuliah', $updateSchema['properties']['id_program_kuliah']['x-laravel-exists']['table']);
        self::assertSame('id', $updateSchema['properties']['id_program_kuliah']['x-laravel-exists']['column']);
        self::assertSame('m_status_mahasiswa', $updateSchema['properties']['id_status_mahasiswa']['x-laravel-exists']['table']);
    }

}
