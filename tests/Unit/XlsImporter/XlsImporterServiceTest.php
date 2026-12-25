<?php

namespace Tests\Unit\XlsImporter;

use App\Core\Application\Support\XlsImporter\XlsImportRequest;
use App\Core\Application\Support\XlsImporter\XlsImporterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\Support\CoreXlsImporterDatabase;
use Tests\Support\CreatesSpreadsheetFiles;
use Tests\TestCase;

final class XlsImporterServiceTest extends TestCase
{
    use CoreXlsImporterDatabase;
    use CreatesSpreadsheetFiles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCoreXlsImporterDatabase();
        $this->seedCoreXlsImporterReferences();
    }

    protected function tearDown(): void
    {
        $this->tearDownSpreadsheetFiles();
        $this->tearDownCoreXlsImporterDatabase();

        parent::tearDown();
    }

    public function test_it_imports_multiple_tables_with_nested_lookup_and_context(): void
    {
        $file = $this->createSpreadsheetFile(
            headers: ['NIM', 'Nama', 'Kode Prodi', 'No HP'],
            rows: [
                ['2026001', 'Budi', 'IF', '08123456789'],
            ],
            sheetName: 'Mahasiswa',
        );

        $service = $this->app->make(XlsImporterService::class);

        $result = $service->import(new XlsImportRequest(
            filename: $file,
            mapping: [
                'sheet' => 'Mahasiswa',
                'header_row' => 1,
                'tables' => [
                    [
                        'table' => 'import_mahasiswa',
                        'alias' => 'mahasiswa',
                        'fields' => [
                            'nim' => 'NIM',
                            'nama' => 'Nama',
                            'prodi_id' => [
                                'lookup' => [
                                    'table' => 'ref_prodi',
                                    'value_field' => 'id',
                                    'filters' => [
                                        'kode' => 'Kode Prodi',
                                    ],
                                ],
                            ],
                            'fakultas_id' => [
                                'lookup' => [
                                    'table' => 'ref_fakultas',
                                    'value_field' => 'id',
                                    'filters' => [
                                        'id' => [
                                            'lookup' => [
                                                'table' => 'ref_prodi',
                                                'value_field' => 'fakultas_id',
                                                'filters' => [
                                                    'kode' => 'Kode Prodi',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'table' => 'import_kontak_mahasiswa',
                        'alias' => 'kontak',
                        'fields' => [
                            'mahasiswa_id' => [
                                'context' => 'mahasiswa.id',
                                'cast' => 'int',
                            ],
                            'no_hp' => 'No HP',
                        ],
                    ],
                ],
            ],
        ));

        self::assertSame(1, $result->totalRows);
        self::assertSame(1, $result->successfulRows);
        self::assertSame(0, $result->failedRows);
        self::assertSame(2, $result->insertedRows);
        self::assertSame(1, DB::table('import_mahasiswa')->count());
        self::assertSame(1, DB::table('import_kontak_mahasiswa')->count());
        self::assertSame(10, DB::table('import_mahasiswa')->value('prodi_id'));
        self::assertSame(1, DB::table('import_mahasiswa')->value('fakultas_id'));
        self::assertSame(1, DB::table('import_kontak_mahasiswa')->value('mahasiswa_id'));
    }

    public function test_it_logs_failed_rows_and_continues_when_one_row_fails(): void
    {
        Log::spy();

        $file = $this->createSpreadsheetFile(
            headers: ['NIM', 'Nama', 'Kode Prodi', 'No HP'],
            rows: [
                ['2026001', 'Budi', 'IF', '08123456789'],
                ['2026002', 'Sari', 'MISSING', '08120000000'],
            ],
        );

        $service = $this->app->make(XlsImporterService::class);

        $result = $service->import(new XlsImportRequest(
            filename: $file,
            mapping: [
                'table' => 'import_mahasiswa',
                'fields' => [
                    'nim' => 'NIM',
                    'nama' => 'Nama',
                    'prodi_id' => [
                        'lookup' => [
                            'table' => 'ref_prodi',
                            'value_field' => 'id',
                            'filters' => [
                                'kode' => 'Kode Prodi',
                            ],
                        ],
                    ],
                    'fakultas_id' => [
                        'lookup' => [
                            'table' => 'ref_fakultas',
                            'value_field' => 'id',
                            'filters' => [
                                'id' => [
                                    'lookup' => [
                                        'table' => 'ref_prodi',
                                        'value_field' => 'fakultas_id',
                                        'filters' => [
                                            'kode' => 'Kode Prodi',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ));

        self::assertSame(2, $result->totalRows);
        self::assertSame(1, $result->successfulRows);
        self::assertSame(1, $result->failedRows);
        self::assertCount(1, $result->failures);
        self::assertSame(1, DB::table('import_mahasiswa')->count());

        Log::shouldHaveReceived('warning')->withArgs(static function (string $message, array $context): bool {
            return $message === 'XLS importer row failed.'
                && ($context['row_number'] ?? null) === 3
                && str_contains((string) ($context['error'] ?? ''), 'Lookup ke tabel [ref_prodi] gagal');
        })->once();
    }

    public function test_it_rejects_invalid_file_extension_before_import(): void
    {
        $file = $this->createNonSpreadsheetFile('txt');
        $service = $this->app->make(XlsImporterService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('harus berformat xls atau xlsx');

        $service->import(new XlsImportRequest(
            filename: $file,
            mapping: [
                'table' => 'import_mahasiswa',
                'fields' => [
                    'nim' => 'NIM',
                ],
            ],
        ));
    }

    public function test_it_validates_required_headers_before_inserting_any_row(): void
    {
        $file = $this->createSpreadsheetFile(
            headers: ['NIM', 'Nama'],
            rows: [
                ['2026001', 'Budi'],
            ],
        );

        $service = $this->app->make(XlsImporterService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Kolom XLS berikut tidak ditemukan');

        try {
            $service->import(new XlsImportRequest(
                filename: $file,
                mapping: [
                    'table' => 'import_mahasiswa',
                    'fields' => [
                        'nim' => 'NIM',
                        'nama' => 'Nama',
                        'prodi_id' => [
                            'lookup' => [
                                'table' => 'ref_prodi',
                                'value_field' => 'id',
                                'filters' => [
                                    'kode' => 'Kode Prodi',
                                ],
                            ],
                        ],
                    ],
                ],
            ));
        } finally {
            self::assertSame(0, DB::table('import_mahasiswa')->count());
        }
    }
}
