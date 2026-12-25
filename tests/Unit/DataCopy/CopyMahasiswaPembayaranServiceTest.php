<?php

namespace Tests\Unit\DataCopy;

use App\Core\Application\Support\DataCopy\CopyMahasiswaPembayaranOptions;
use App\Core\Application\Support\DataCopy\CopyMahasiswaPembayaranService;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranDetailSourceRow;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranHeaderSourceRow;
use RuntimeException;
use Tests\Support\FakeMahasiswaPembayaranSourceReader;
use Tests\Support\FakeMahasiswaPembayaranTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyMahasiswaPembayaranServiceTest extends TestCase
{
    public function test_it_copies_valid_headers_and_details_with_duplicate_handling(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: [
                'A001' => 10,
                'A002' => 20,
            ],
            existingMetodeIds: [1 => true, 2 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true, 8 => true],
            headerSequenceValue: 200,
            detailSequenceValue: 300,
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader($this->headerRows(), $this->detailRows()),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions(chunk: 2));

        self::assertSame(5, $result->sourceActiveHeaderRows);
        self::assertSame(5, $result->sourceActiveDetailRows);
        self::assertSame(4, $result->matchedNimHeaderRows);
        self::assertSame(2, $result->validHeaderRows);
        self::assertSame(1, $result->headerSkipBreakdown['mahasiswa_account_missing']);
        self::assertSame(1, $result->headerSkipBreakdown['duplicate_header']);
        self::assertSame(1, $result->headerSkipBreakdown['metode_missing']);
        self::assertSame(3, $result->tahunMapped);
        self::assertSame(2, $result->insertedHeaderRows);
        self::assertSame(1, $result->validDetailRows);
        self::assertSame(1, $result->insertedDetailRows);
        self::assertSame(2, $result->detailSkipBreakdown['duplicate_detail']);
        self::assertSame(1, $result->detailSkipBreakdown['header_missing']);
        self::assertSame(1, $result->detailSkipBreakdown['komponen_missing']);
        self::assertSame(200, $result->headerSequenceValue);
        self::assertSame(300, $result->detailSequenceValue);
        self::assertSame(102, $target->insertedHeaderRows[0]['id']);
        self::assertNull($target->insertedHeaderRows[0]['id_file_bukti']);
        self::assertSame(111, $target->insertedHeaderRows[0]['id_tahun_akademik']);
        self::assertSame(202, $target->insertedDetailRows[0]['id']);
        self::assertSame(102, $target->insertedDetailRows[0]['id_mahasiswa_biaya_pembayaran']);
    }

    public function test_it_fails_when_tagihan_missing(): void
    {
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader([], []),
            new FakeMahasiswaPembayaranTargetRepository(mahasiswaBiayaKuliahRows: 0),
            new FakeTransactionManager(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Target public.mahasiswa_biaya_kuliah harus sudah terisi');

        $service->execute(new CopyMahasiswaPembayaranOptions());
    }

    public function test_dry_run_does_not_insert_or_reset_sequences(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true],
            headerSequenceValue: 999,
            detailSequenceValue: 1000,
        );
        $transactions = new FakeTransactionManager();
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', 1, 'cash', 1000, 4, 'trx', 10, 11, true, false, null, null, null)],
                [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, 1000, null, null)],
            ),
            $target,
            $transactions,
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions(dryRun: true));

        self::assertSame(1, $result->insertedHeaderRows);
        self::assertSame(1, $result->insertedDetailRows);
        self::assertNull($result->headerSequenceValue);
        self::assertNull($result->detailSequenceValue);
        self::assertSame([], $target->insertedHeaderRows);
        self::assertSame([], $target->insertedDetailRows);
        self::assertFalse($target->headerSequenceReset);
        self::assertFalse($target->detailSequenceReset);
        self::assertSame([], $target->ensuredPlaceholderMetode);
        self::assertSame(0, $transactions->runs);
    }

    public function test_it_skips_negative_jumlah_bayar_rows(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true],
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', 1, 'cash', -1000, 4, 'trx', 10, 11, true, false, null, null, null)],
                [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, -500, null, null)],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions());

        self::assertSame(1, $result->matchedNimHeaderRows);
        self::assertSame(0, $result->validHeaderRows);
        self::assertSame(0, $result->validDetailRows);
        self::assertSame(1, $result->headerSkipBreakdown['negative_jml_bayar']);
        self::assertSame(1, $result->detailSkipBreakdown['header_missing']);
        self::assertSame(0, $result->detailSkipBreakdown['negative_jml_bayar']);
        self::assertSame([], $target->insertedHeaderRows);
        self::assertSame([], $target->insertedDetailRows);
    }

    public function test_it_skips_negative_detail_jumlah_bayar_when_header_is_valid(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true],
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', 1, 'cash', 1000, 4, 'trx', 10, 11, true, false, null, null, null)],
                [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, -500, null, null)],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions());

        self::assertSame(1, $result->validHeaderRows);
        self::assertSame(1, $result->insertedHeaderRows);
        self::assertSame(0, $result->validDetailRows);
        self::assertSame(1, $result->detailSkipBreakdown['negative_jml_bayar']);
        self::assertCount(1, $target->insertedHeaderRows);
        self::assertSame([], $target->insertedDetailRows);
    }

    public function test_it_skips_header_without_tanggal_bayar(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true],
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', null, 1, 'cash', 1000, 4, 'trx', 10, 11, true, false, null, null, null)],
                [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, 500, null, null)],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions());

        self::assertSame(1, $result->matchedNimHeaderRows);
        self::assertSame(1, $result->headerSkipBreakdown['tgl_bayar_missing']);
        self::assertSame(1, $result->detailSkipBreakdown['header_missing']);
        self::assertSame([], $target->insertedHeaderRows);
        self::assertSame([], $target->insertedDetailRows);
    }

    public function test_it_skips_header_without_tahun_akademik(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            existingKomponenIds: [7 => true],
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', 1, 'cash', 1000, 4, 'trx', 10, null, true, false, null, null, null)],
                [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, 500, null, null)],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions());

        self::assertSame(1, $result->matchedNimHeaderRows);
        self::assertSame(1, $result->headerSkipBreakdown['tahun_missing']);
        self::assertSame(1, $result->detailSkipBreakdown['header_missing']);
        self::assertSame([], $target->insertedHeaderRows);
        self::assertSame([], $target->insertedDetailRows);
    }

    public function test_it_skips_detail_groups_when_total_exceeds_header(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true, 8 => true],
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', 1, 'cash', 1000, 4, 'trx', 10, 11, true, false, null, null, null)],
                [
                    new MahasiswaPembayaranDetailSourceRow(3, 1, 9, 100, 7, 900, null, null),
                    new MahasiswaPembayaranDetailSourceRow(2, 1, 10, 101, 8, 200, null, null),
                ],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions());

        self::assertSame(1, $result->validHeaderRows);
        self::assertSame(1, $result->insertedHeaderRows);
        self::assertSame(0, $result->insertedDetailRows);
        self::assertSame(0, $result->validDetailRows);
        self::assertSame(2, $result->detailSkipBreakdown['detail_total_exceeds_header']);
        self::assertSame([], $target->insertedDetailRows);
    }

    public function test_it_uses_placeholder_metode_and_skips_existing_rows_incrementally(): void
    {
        $target = new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true],
            existingHeaderIds: [1 => true],
            existingDetailIds: [2 => true],
        );
        $service = new CopyMahasiswaPembayaranService(
            new FakeMahasiswaPembayaranSourceReader(
                [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', null, 'cash', 1000, 4, 'trx', 10, 11, true, false, null, null, null)],
                [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, 1000, null, null)],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyMahasiswaPembayaranOptions());

        self::assertSame(1, $result->validHeaderRows);
        self::assertSame(0, $result->insertedHeaderRows);
        self::assertSame(1, $result->existingHeaderRows);
        self::assertSame(1, $result->placeholderMetodeUsed);
        self::assertSame(1, $result->validDetailRows);
        self::assertSame(0, $result->insertedDetailRows);
        self::assertSame(1, $result->existingDetailRows);
        self::assertSame(-30010, $target->ensuredPlaceholderMetode['id']);
    }

    /**
     * @return array<int, MahasiswaPembayaranHeaderSourceRow>
     */
    private function headerRows(): array
    {
        return [
            new MahasiswaPembayaranHeaderSourceRow(102, 2, 'A001', '2024-01-02', 1, 'cash', 2000, 4, 'trx-1', 10, 11, true, false, ['ok' => true], '2024-01-02 00:00:00', '2024-01-02 01:00:00'),
            new MahasiswaPembayaranHeaderSourceRow(101, 1, 'A001', '2024-01-02', 1, 'cash', 2000, 4, 'trx-1', 10, 11, false, false, null, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
            new MahasiswaPembayaranHeaderSourceRow(100, 1, 'A404', '2024-01-03', 1, 'cash', 1500, 4, 'trx-2', 11, 11, false, false, null, null, null),
            new MahasiswaPembayaranHeaderSourceRow(99, 1, 'A002', '2024-01-04', 9, 'cash', 1700, 4, 'trx-3', 12, 11, false, false, null, null, null),
            new MahasiswaPembayaranHeaderSourceRow(98, 1, 'A002', '2024-01-05', 2, 'bank', 1800, null, 'trx-4', 13, 11, false, true, null, null, null),
        ];
    }

    /**
     * @return array<int, MahasiswaPembayaranDetailSourceRow>
     */
    private function detailRows(): array
    {
        return [
            new MahasiswaPembayaranDetailSourceRow(202, 101, 1002, 5002, 7, 2000, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
            new MahasiswaPembayaranDetailSourceRow(201, 102, 1001, 5001, 7, 1500, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
            new MahasiswaPembayaranDetailSourceRow(200, 102, 1000, 5000, 7, 1000, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
            new MahasiswaPembayaranDetailSourceRow(199, 100, 999, 4999, 8, 500, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
            new MahasiswaPembayaranDetailSourceRow(198, 98, 998, 4998, 99, 600, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
        ];
    }
}
