<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\CoreXlsImporterDatabase;
use Tests\Support\CreatesSpreadsheetFiles;
use Tests\TestCase;

final class CoreLibraryXlsImporterCommandTest extends TestCase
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

    public function test_command_can_be_called_via_artisan_facade_and_prints_summary(): void
    {
        $file = $this->createSpreadsheetFile(
            headers: ['NIM', 'Nama', 'Kode Prodi', 'No HP'],
            rows: [
                ['2026001', 'Budi', 'IF', '08123456789'],
            ],
            sheetName: 'Mahasiswa',
        );

        $mapping = [
            'sheet' => 'Mahasiswa',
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
                    'fields' => [
                        'mahasiswa_id' => [
                            'context' => 'mahasiswa.id',
                            'cast' => 'int',
                        ],
                        'no_hp' => 'No HP',
                    ],
                ],
            ],
        ];

        $exitCode = Artisan::call('core:library:xls-importer', [
            'filename' => $file,
            'arraymapping' => json_encode($mapping, JSON_THROW_ON_ERROR),
        ]);

        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('XLS import completed.', $output);
        self::assertStringContainsString('successful rows: 1', $output);
        self::assertStringContainsString('table [import_mahasiswa]: 1', $output);
        self::assertStringContainsString('table [import_kontak_mahasiswa]: 1', $output);
        self::assertSame(1, DB::table('import_mahasiswa')->count());
        self::assertSame(1, DB::table('import_kontak_mahasiswa')->count());
    }

    public function test_command_returns_failure_for_invalid_mapping_json(): void
    {
        $file = $this->createSpreadsheetFile(
            headers: ['NIM'],
            rows: [['2026001']],
        );

        $exitCode = Artisan::call('core:library:xls-importer', [
            'filename' => $file,
            'arraymapping' => '{invalid-json}',
        ]);

        $output = Artisan::output();

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('bukan JSON yang valid', $output);
    }
}
