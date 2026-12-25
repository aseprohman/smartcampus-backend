<?php

namespace Tests\Unit\DataCopy;

use App\Core\Application\Support\DataCopy\BeasiswaPenerimaDetailSourceRow;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaHeaderSourceRow;
use App\Core\Application\Support\DataCopy\CopyBeasiswaPenerimaOptions;
use App\Core\Application\Support\DataCopy\CopyBeasiswaPenerimaService;
use RuntimeException;
use Tests\Support\FakeBeasiswaPenerimaSourceReader;
use Tests\Support\FakeBeasiswaPenerimaTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyBeasiswaPenerimaServiceTest extends TestCase
{
    public function test_it_copies_headers_and_details_with_mapping_rules(): void
    {
        $target = new FakeBeasiswaPenerimaTargetRepository(
            mahasiswaAccountIdsByNim: [
                'A001' => 10,
                'A002' => 20,
            ],
            existingBeasiswaIds: [1 => true, 2 => true],
            existingTahunIds: [11 => true],
            existingKomponenIds: [7 => true],
            headerSequenceValue: 100,
            detailSequenceValue: 200,
        );
        $service = new CopyBeasiswaPenerimaService(
            new FakeBeasiswaPenerimaSourceReader($this->headerRows(), $this->detailRows()),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyBeasiswaPenerimaOptions(chunk: 2));

        self::assertSame(5, $result->sourceActiveHeaderRows);
        self::assertSame(4, $result->sourceActiveDetailRows);
        self::assertSame(4, $result->matchedNimHeaderRows);
        self::assertSame(2, $result->validHeaderRows);
        self::assertSame(1, $result->headerSkipBreakdown['mahasiswa_account_missing']);
        self::assertSame(1, $result->headerSkipBreakdown['nominal_amount_missing']);
        self::assertSame(1, $result->headerSkipBreakdown['duplicate_header']);
        self::assertSame(2, $result->insertedHeaderRows);
        self::assertSame(3, $result->matchedNimDetailRows);
        self::assertSame(1, $result->validDetailRows);
        self::assertSame(1, $result->detailSkipBreakdown['mahasiswa_account_missing']);
        self::assertSame(1, $result->detailSkipBreakdown['komponen_missing']);
        self::assertSame(1, $result->detailSkipBreakdown['duplicate_detail']);
        self::assertSame(1, $result->insertedDetailRows);
        self::assertSame(100, $result->headerSequenceValue);
        self::assertSame(200, $result->detailSequenceValue);
        self::assertNull($target->insertedHeaderRows[0]['jml_beasiswa']);
        self::assertSame(900000, $target->insertedHeaderRows[1]['jml_beasiswa']);
    }

    public function test_it_fails_when_target_is_not_empty_or_tagihan_missing(): void
    {
        $service = new CopyBeasiswaPenerimaService(
            new FakeBeasiswaPenerimaSourceReader([], []),
            new FakeBeasiswaPenerimaTargetRepository(existingHeaderRows: 1),
            new FakeTransactionManager(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Target public.beasiswa_penerima harus kosong');

        $service->execute(new CopyBeasiswaPenerimaOptions());
    }

    public function test_dry_run_does_not_insert_or_reset_sequences(): void
    {
        $target = new FakeBeasiswaPenerimaTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingBeasiswaIds: [1 => true],
            existingTahunIds: [11 => true],
            headerSequenceValue: 123,
            detailSequenceValue: 456,
        );
        $transactions = new FakeTransactionManager();
        $service = new CopyBeasiswaPenerimaService(
            new FakeBeasiswaPenerimaSourceReader(
                [new BeasiswaPenerimaHeaderSourceRow(1, 1, 1, 'A001', 11, null, null, 50, true, null, null)],
                [],
            ),
            $target,
            $transactions,
        );

        $result = $service->execute(new CopyBeasiswaPenerimaOptions(dryRun: true));

        self::assertSame(1, $result->insertedHeaderRows);
        self::assertSame(0, $result->insertedDetailRows);
        self::assertNull($result->headerSequenceValue);
        self::assertNull($result->detailSequenceValue);
        self::assertSame([], $target->insertedHeaderRows);
        self::assertFalse($target->headerSequenceReset);
        self::assertFalse($target->detailSequenceReset);
        self::assertSame(0, $transactions->runs);
    }

    public function test_it_skips_header_when_tahun_or_beasiswa_is_missing(): void
    {
        $target = new FakeBeasiswaPenerimaTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingBeasiswaIds: [1 => true],
            existingTahunIds: [11 => true],
        );
        $service = new CopyBeasiswaPenerimaService(
            new FakeBeasiswaPenerimaSourceReader([
                new BeasiswaPenerimaHeaderSourceRow(1, null, 1, 'A001', 11, null, 100000, 0, false, null, null),
                new BeasiswaPenerimaHeaderSourceRow(2, 1, 1, 'A001', null, null, 100000, 0, false, null, null),
            ], []),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyBeasiswaPenerimaOptions());

        self::assertSame(1, $result->headerSkipBreakdown['beasiswa_missing']);
        self::assertSame(1, $result->headerSkipBreakdown['tahun_missing']);
        self::assertSame([], $target->insertedHeaderRows);
    }

    public function test_it_skips_header_when_trigger_allocation_fails(): void
    {
        $target = new FakeBeasiswaPenerimaTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingBeasiswaIds: [1 => true],
            existingTahunIds: [11 => true],
            failingHeaderIds: [1],
        );
        $service = new CopyBeasiswaPenerimaService(
            new FakeBeasiswaPenerimaSourceReader(
                [new BeasiswaPenerimaHeaderSourceRow(1, 1, 1, 'A001', 11, null, null, 50, true, null, null)],
                [],
            ),
            $target,
            new FakeTransactionManager(),
        );

        $result = $service->execute(new CopyBeasiswaPenerimaOptions());

        self::assertSame(0, $result->validHeaderRows);
        self::assertSame(0, $result->insertedHeaderRows);
        self::assertSame(1, $result->headerSkipBreakdown['trigger_allocation_failed']);
    }

    /**
     * @return array<int, BeasiswaPenerimaHeaderSourceRow>
     */
    private function headerRows(): array
    {
        return [
            new BeasiswaPenerimaHeaderSourceRow(105, 1, 1, 'A001', 11, null, null, 50, true, '2024-01-05 00:00:00', '2024-01-05 01:00:00'),
            new BeasiswaPenerimaHeaderSourceRow(104, 2, 2, 'A002', 11, null, 900000, 0, false, '2024-01-04 00:00:00', '2024-01-04 01:00:00'),
            new BeasiswaPenerimaHeaderSourceRow(103, 2, 2, 'A002', 11, null, 800000, 0, false, '2024-01-03 00:00:00', '2024-01-03 01:00:00'),
            new BeasiswaPenerimaHeaderSourceRow(102, 2, 3, 'A404', 11, null, 700000, 0, false, null, null),
            new BeasiswaPenerimaHeaderSourceRow(101, 2, 4, 'A002', 11, null, 0, 0, false, null, null),
        ];
    }

    /**
     * @return array<int, BeasiswaPenerimaDetailSourceRow>
     */
    private function detailRows(): array
    {
        return [
            new BeasiswaPenerimaDetailSourceRow(204, 1, 7, 11, 1, 'A001', 500000, '2024-01-04 00:00:00', '2024-01-04 01:00:00'),
            new BeasiswaPenerimaDetailSourceRow(203, 1, 7, 11, 1, 'A001', 400000, '2024-01-03 00:00:00', '2024-01-03 01:00:00'),
            new BeasiswaPenerimaDetailSourceRow(202, 1, 99, 11, 2, 'A002', 300000, '2024-01-02 00:00:00', '2024-01-02 01:00:00'),
            new BeasiswaPenerimaDetailSourceRow(201, 1, 7, 11, 3, 'A404', 200000, '2024-01-01 00:00:00', '2024-01-01 01:00:00'),
        ];
    }
}
