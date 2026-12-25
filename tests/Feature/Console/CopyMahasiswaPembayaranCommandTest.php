<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\DataCopy\CopyMahasiswaPembayaranService;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranSourceReaderInterface;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranTargetRepositoryInterface;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranHeaderSourceRow;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranDetailSourceRow;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use Tests\Support\FakeMahasiswaPembayaranSourceReader;
use Tests\Support\FakeMahasiswaPembayaranTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyMahasiswaPembayaranCommandTest extends TestCase
{
    public function test_command_prints_summary(): void
    {
        $this->app->bind(MahasiswaPembayaranSourceReaderInterface::class, static fn () => new FakeMahasiswaPembayaranSourceReader(
            [new MahasiswaPembayaranHeaderSourceRow(1, 1, 'A001', '2024-01-01', 1, 'cash', 1000, 4, 'trx', 10, 11, true, false, null, null, null)],
            [new MahasiswaPembayaranDetailSourceRow(2, 1, 9, 100, 7, 1000, null, null)],
        ));
        $this->app->bind(MahasiswaPembayaranTargetRepositoryInterface::class, static fn () => new FakeMahasiswaPembayaranTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingMetodeIds: [1 => true],
            existingVendorIds: [4 => true],
            tahunIdMappings: [11 => 111],
            existingKomponenIds: [7 => true],
            headerSequenceValue: 1,
            detailSequenceValue: 2,
        ));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:copy-mahasiswa-pembayaran', ['--dry-run' => true])
            ->expectsOutputToContain('Copy mahasiswa pembayaran completed.')
            ->expectsOutputToContain('source active header rows: 1')
            ->expectsOutputToContain('tahun mapped: 1')
            ->expectsOutputToContain('inserted detail rows: 1')
            ->assertExitCode(0);
    }

    public function test_command_returns_failure_on_runtime_exception(): void
    {
        $this->app->bind(MahasiswaPembayaranSourceReaderInterface::class, static fn () => new FakeMahasiswaPembayaranSourceReader([], []));
        $this->app->bind(MahasiswaPembayaranTargetRepositoryInterface::class, static fn () => new FakeMahasiswaPembayaranTargetRepository(mahasiswaBiayaKuliahRows: 0));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:copy-mahasiswa-pembayaran')
            ->expectsOutputToContain('Target public.mahasiswa_biaya_kuliah harus sudah terisi')
            ->assertExitCode(1);
    }
}
