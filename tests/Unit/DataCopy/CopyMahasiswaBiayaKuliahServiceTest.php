<?php

namespace Tests\Unit\DataCopy;

use App\Core\Application\Support\DataCopy\CopyMahasiswaBiayaKuliahOptions;
use App\Core\Application\Support\DataCopy\CopyMahasiswaBiayaKuliahService;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahSourceRow;
use RuntimeException;
use Tests\Support\FakeMahasiswaBiayaKuliahSourceReader;
use Tests\Support\FakeMahasiswaBiayaKuliahTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyMahasiswaBiayaKuliahServiceTest extends TestCase
{
    public function test_it_copies_valid_rows_and_skips_invalid_mappings(): void
    {
        $service = new CopyMahasiswaBiayaKuliahService(
            new FakeMahasiswaBiayaKuliahSourceReader($this->rows()),
            new FakeMahasiswaBiayaKuliahTargetRepository(
                mahasiswaAccountIdsByNim: [
                    'A001' => 10,
                    'A004' => 40,
                    'A005' => 50,
                ],
                existingKomponenIds: [
                    7 => true,
                    8 => true,
                    9 => true,
                ],
                existingTahunIds: [
                    11 => true,
                    12 => true,
                ],
                sequenceValue: 123103,
            ),
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaBiayaKuliahOptions(chunk: 2));

        self::assertSame(5, $result->sourceActiveRows);
        self::assertSame(4, $result->matchedNimRows);
        self::assertSame(2, $result->validForeignKeyRows);
        self::assertSame(2, $result->insertedRows);
        self::assertSame(3, $result->skippedRows);
        self::assertSame(123103, $result->sequenceValue);
        self::assertSame(0, $result->skipBreakdown['nim_missing']);
        self::assertSame(1, $result->skipBreakdown['mahasiswa_account_missing']);
        self::assertSame(1, $result->skipBreakdown['komponen_missing']);
        self::assertSame(1, $result->skipBreakdown['tahun_missing']);
        self::assertSame(0, $result->skipBreakdown['duplicate_target_key']);
    }

    public function test_it_fails_when_target_is_not_empty_without_force(): void
    {
        $service = new CopyMahasiswaBiayaKuliahService(
            new FakeMahasiswaBiayaKuliahSourceReader($this->rows()),
            new FakeMahasiswaBiayaKuliahTargetRepository(existingRows: 1),
            new FakeTransactionManager(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Target public.mahasiswa_biaya_kuliah harus kosong');

        $service->execute(new CopyMahasiswaBiayaKuliahOptions());
    }

    public function test_dry_run_does_not_insert_or_reset_sequence(): void
    {
        $target = new FakeMahasiswaBiayaKuliahTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingKomponenIds: [7 => true],
            existingTahunIds: [11 => true],
            sequenceValue: 999,
        );
        $transactions = new FakeTransactionManager();
        $service = new CopyMahasiswaBiayaKuliahService(
            new FakeMahasiswaBiayaKuliahSourceReader([
                new MahasiswaBiayaKuliahSourceRow(1, 1, 'A001', 7, 11, 1000, 0, 0, 1000, false, null, null, null),
            ]),
            $target,
            $transactions,
        );

        $result = $service->execute(new CopyMahasiswaBiayaKuliahOptions(dryRun: true));

        self::assertSame(1, $result->insertedRows);
        self::assertNull($result->sequenceValue);
        self::assertSame([], $target->insertedRows);
        self::assertFalse($target->sequenceReset);
        self::assertSame(0, $transactions->runs);
    }

    public function test_it_skips_duplicate_target_keys_and_keeps_latest_source_row(): void
    {
        $target = new FakeMahasiswaBiayaKuliahTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingKomponenIds: [7 => true],
            existingTahunIds: [11 => true],
            sequenceValue: 2,
        );
        $service = new CopyMahasiswaBiayaKuliahService(
            new FakeMahasiswaBiayaKuliahSourceReader([
                new MahasiswaBiayaKuliahSourceRow(20, 1, 'A001', 7, 11, 2000, 0, 0, 2000, false, null, null, null),
                new MahasiswaBiayaKuliahSourceRow(10, 1, 'A001', 7, 11, 1000, 0, 0, 1000, false, null, null, null),
            ]),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaBiayaKuliahOptions(chunk: 10));

        self::assertSame(1, $result->insertedRows);
        self::assertSame(1, $result->skippedRows);
        self::assertSame(1, $result->skipBreakdown['duplicate_target_key']);
        self::assertSame(20, $target->insertedRows[0]['id']);
    }

    /**
     * @return array<int, MahasiswaBiayaKuliahSourceRow>
     */
    private function rows(): array
    {
        return [
            new MahasiswaBiayaKuliahSourceRow(1, 100, 'A001', 7, 11, 1000, 0, 0, 1000, false, ['note' => 'ok'], '2024-01-01 00:00:00', '2024-01-02 00:00:00'),
            new MahasiswaBiayaKuliahSourceRow(2, 200, 'A002', 7, 11, 2000, 0, 0, 2000, false, null, null, null),
            new MahasiswaBiayaKuliahSourceRow(3, 300, 'A004', 99, 11, 3000, 0, 0, 3000, false, null, null, null),
            new MahasiswaBiayaKuliahSourceRow(4, 400, 'A005', 8, 99, 4000, 0, 0, 4000, false, null, null, null),
            new MahasiswaBiayaKuliahSourceRow(5, 500, 'A004', 9, 12, 5000, 0, 0, 5000, true, null, '2024-01-01 00:00:00', '2024-01-02 00:00:00'),
        ];
    }
}
