<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahSourceReaderInterface;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahSourceRow;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahTargetRepositoryInterface;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use Tests\Support\FakeMahasiswaBiayaKuliahSourceReader;
use Tests\Support\FakeMahasiswaBiayaKuliahTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyMahasiswaBiayaKuliahCommandTest extends TestCase
{
    public function test_command_prints_summary_from_service_result(): void
    {
        $this->app->bind(MahasiswaBiayaKuliahSourceReaderInterface::class, static fn () => new FakeMahasiswaBiayaKuliahSourceReader([
            new MahasiswaBiayaKuliahSourceRow(1, 10, 'A001', 7, 11, 1000, 0, 0, 1000, false, null, null, null),
            new MahasiswaBiayaKuliahSourceRow(2, 20, 'X001', 99, 11, 1000, 0, 0, 1000, false, null, null, null),
        ]));
        $this->app->bind(MahasiswaBiayaKuliahTargetRepositoryInterface::class, static fn () => new FakeMahasiswaBiayaKuliahTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 101],
            existingKomponenIds: [7 => true],
            existingTahunIds: [11 => true],
            sequenceValue: 1,
        ));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:copy-mahasiswa-biaya-kuliah', ['--dry-run' => true])
            ->expectsOutputToContain('Copy mahasiswa_biaya_kuliah completed.')
            ->expectsOutputToContain('source active rows: 2')
            ->expectsOutputToContain('inserted rows: 1')
            ->expectsOutputToContain('reason=mahasiswa_account_missing')
            ->assertExitCode(0);
    }

    public function test_command_returns_failure_on_runtime_exception(): void
    {
        $this->app->bind(MahasiswaBiayaKuliahSourceReaderInterface::class, static fn () => new FakeMahasiswaBiayaKuliahSourceReader([
            new MahasiswaBiayaKuliahSourceRow(1, 10, 'A001', 7, 11, 1000, 0, 0, 1000, false, null, null, null),
        ]));
        $this->app->bind(MahasiswaBiayaKuliahTargetRepositoryInterface::class, static fn () => new FakeMahasiswaBiayaKuliahTargetRepository(existingRows: 1));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:copy-mahasiswa-biaya-kuliah')
            ->expectsOutputToContain('Target public.mahasiswa_biaya_kuliah harus kosong')
            ->assertExitCode(1);
    }
}
