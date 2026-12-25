<?php

namespace Tests\Unit;

use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use App\Modules\Akademik\Presentation\Http\Resources\Aktivitas\MJenisAktivitaResource;
use App\Modules\Akademik\Presentation\Http\Resources\Mahasiswa\MahasiswaResource;
use App\Modules\HR\Presentation\Http\Resources\Profil\BiodataResource;
use App\Modules\IAM\Presentation\Http\Resources\PermissionResource;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use App\Modules\LMS\Presentation\Http\Resources\Learning\LmsCourseOfferingResource;
use Superapps\OpenApiGenerator\Services\ResourceSchemaExtractor;
use Tests\TestCase;

final class OpenApiResourceSchemaExtractorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(SchemaInspectorInterface::class, static fn () => new OpenApiResourceSchemaInspectorFake());
    }

    public function test_it_extracts_resource_fields_from_when_loaded_patterns(): void
    {
        $schema = app(ResourceSchemaExtractor::class)->schema(UserResource::class);

        self::assertArrayHasKey('profile', $schema['properties']);
        self::assertArrayHasKey('roles', $schema['properties']);
        self::assertArrayHasKey('direct_permissions', $schema['properties']);
        self::assertArrayHasKey('access_scopes', $schema['properties']);
        self::assertSame('array', $schema['properties']['roles']['type']);
        self::assertSame('array', $schema['properties']['direct_permissions']['type']);
        self::assertSame('array', $schema['properties']['access_scopes']['type']);
        self::assertSame(['string', 'null'], $schema['properties']['created_at']['type']);
        self::assertSame('date-time', $schema['properties']['created_at']['format']);
    }

    public function test_it_uses_resource_fields_and_model_casts_for_scalar_schema_inference(): void
    {
        $schema = app(ResourceSchemaExtractor::class)->schema(MJenisAktivitaResource::class);

        self::assertFalse($schema['additionalProperties']);
        self::assertSame('integer', $schema['properties']['id']['type']);
        self::assertSame(['string', 'null'], $schema['properties']['jenis_aktivitas']['type']);
        self::assertSame('boolean', $schema['properties']['kampus_merdeka']['type']);
        self::assertSame(['string', 'null'], $schema['properties']['id_feeder']['type']);
        self::assertSame('boolean', $schema['properties']['is_mbkm']['type']);
        self::assertSame(['string', 'null'], $schema['properties']['created_at']['type']);
        self::assertSame('date-time', $schema['properties']['created_at']['format']);
        self::assertSame(['string', 'null'], $schema['properties']['deleted_at']['type']);
        self::assertSame('date-time', $schema['properties']['deleted_at']['format']);
    }

    public function test_it_extracts_direct_eloquent_relations_as_nested_schema(): void
    {
        $schema = app(ResourceSchemaExtractor::class)->schema(MahasiswaResource::class);

        self::assertArrayHasKey('programKuliah', $schema['properties']);
        self::assertArrayHasKey('jalurPendaftaran', $schema['properties']);
        self::assertArrayHasKey('statusMahasiswa', $schema['properties']);

        self::assertArrayHasKey('anyOf', $schema['properties']['programKuliah']);
        self::assertSame('object', $schema['properties']['programKuliah']['anyOf'][0]['type']);
        self::assertArrayHasKey('properties', $schema['properties']['programKuliah']['anyOf'][0]);
        self::assertArrayHasKey('id_prodi', $schema['properties']['programKuliah']['anyOf'][0]['properties']);
        self::assertArrayHasKey('tgl_awal', $schema['properties']['programKuliah']['anyOf'][0]['properties']);

        self::assertArrayHasKey('anyOf', $schema['properties']['jalurPendaftaran']);
        self::assertSame('object', $schema['properties']['jalurPendaftaran']['anyOf'][0]['type']);
        self::assertArrayHasKey('jalur_registrasi', $schema['properties']['jalurPendaftaran']['anyOf'][0]['properties']);

        self::assertArrayHasKey('anyOf', $schema['properties']['statusMahasiswa']);
        self::assertSame('object', $schema['properties']['statusMahasiswa']['anyOf'][0]['type']);
        self::assertArrayHasKey('status', $schema['properties']['statusMahasiswa']['anyOf'][0]['properties']);
        self::assertArrayNotHasKey('krsMahasiswa', $schema['properties']);
    }

    public function test_it_uses_database_schema_for_scalar_fields_without_model_casts(): void
    {
        $schema = app(ResourceSchemaExtractor::class)->schema(BiodataResource::class);

        self::assertSame(['integer', 'null'], $schema['properties']['id_ref_agama']['type']);
        self::assertSame(['integer', 'null'], $schema['properties']['anak_ke']['type']);
        self::assertSame(['integer', 'null'], $schema['properties']['jml_sodara']['type']);
        self::assertSame(['number', 'null'], $schema['properties']['berat_badan']['type']);
        self::assertSame(['number', 'null'], $schema['properties']['tinggi_badan']['type']);
        self::assertSame(['string', 'null'], $schema['properties']['tgl_lahir']['type']);
        self::assertSame('date', $schema['properties']['tgl_lahir']['format']);

        self::assertArrayHasKey('anyOf', $schema['properties']['kecamatan']);
        self::assertSame(['integer', 'null'], $schema['properties']['kecamatan']['anyOf'][0]['properties']['id_kota']['type']);

        self::assertArrayHasKey('anyOf', $schema['properties']['refAgama']);
        self::assertSame(['integer', 'null'], $schema['properties']['refAgama']['anyOf'][0]['properties']['id_ref_kategori']['type']);
    }

    public function test_it_ignores_commented_resource_fields_when_generating_schema(): void
    {
        $schema = app(ResourceSchemaExtractor::class)->schema(PermissionResource::class);

        self::assertArrayHasKey('id', $schema['properties']);
        self::assertArrayHasKey('updated_at', $schema['properties']);
        self::assertArrayHasKey('system_module', $schema['properties']);
        self::assertArrayHasKey('system_feature', $schema['properties']);
        self::assertArrayNotHasKey('deleted_at', $schema['properties']);
        self::assertArrayNotHasKey('roles', $schema['properties']);
        self::assertArrayNotHasKey('users', $schema['properties']);
        self::assertArrayNotHasKey('route_permissions', $schema['properties']);
    }

    public function test_it_applies_explicit_resource_contract_overrides(): void
    {
        $schema = app(ResourceSchemaExtractor::class)->schema(LmsCourseOfferingResource::class);

        self::assertSame(['draft', 'published', 'ongoing', 'completed', 'archived', 'cancelled'], $schema['properties']['status']['enum']);
        self::assertSame(['object', 'null'], $schema['properties']['settings']['type']);
        self::assertTrue($schema['properties']['settings']['additionalProperties']);
    }
}

final class OpenApiResourceSchemaInspectorFake implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false],
                    ['name' => 'nama_lengkap', 'type_name' => 'varchar', 'nullable' => false],
                    ['name' => 'tgl_lahir', 'type_name' => 'date', 'nullable' => true],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'anak_ke', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'jml_sodara', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'berat_badan', 'type_name' => 'numeric', 'nullable' => true],
                    ['name' => 'tinggi_badan', 'type_name' => 'numeric', 'nullable' => true],
                    ['name' => 'id_kecamatan', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false],
                    ['name' => 'id_ref_kategori', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'ref_data', 'type_name' => 'varchar', 'nullable' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'id_feeder', 'type_name' => 'varchar', 'nullable' => true],
                    ['name' => 'is_active', 'type_name' => 'bool', 'nullable' => false],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'm_ref_kategori' => [
                'table' => 'm_ref_kategori',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false],
                    ['name' => 'ref_kategori', 'type_name' => 'varchar', 'nullable' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'm_kecamatan' => [
                'table' => 'm_kecamatan',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false],
                    ['name' => 'id_kota', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'kecamatan', 'type_name' => 'varchar', 'nullable' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'id_feeder', 'type_name' => 'varchar', 'nullable' => true],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'm_kota' => [
                'table' => 'm_kota',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false],
                    ['name' => 'id_provinsi', 'type_name' => 'int4', 'nullable' => true],
                    ['name' => 'kabkota', 'type_name' => 'varchar', 'nullable' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'id_feeder', 'type_name' => 'varchar', 'nullable' => true],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            'm_provinsi' => [
                'table' => 'm_provinsi',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false],
                    ['name' => 'provinsi', 'type_name' => 'varchar', 'nullable' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true],
                    ['name' => 'id_feeder', 'type_name' => 'varchar', 'nullable' => true],
                ],
                'indexes' => [],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'm_ref_data', 'm_ref_kategori', 'm_kecamatan', 'm_kota', 'm_provinsi'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), $this->getTableListing($connection), true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}
