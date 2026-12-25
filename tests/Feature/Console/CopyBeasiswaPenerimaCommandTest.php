<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\DataCopy\BeasiswaPenerimaHeaderSourceRow;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaSourceReaderInterface;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaTargetRepositoryInterface;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use Tests\Support\FakeBeasiswaPenerimaSourceReader;
use Tests\Support\FakeBeasiswaPenerimaTargetRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CopyBeasiswaPenerimaCommandTest extends TestCase
{
    public function test_command_prints_summary(): void
    {
        $this->app->bind(BeasiswaPenerimaSourceReaderInterface::class, static fn () => new FakeBeasiswaPenerimaSourceReader(
            [new BeasiswaPenerimaHeaderSourceRow(1, 1, 1, 'A001', 11, null, null, 50, true, null, null)],
            [],
        ));
        $this->app->bind(BeasiswaPenerimaTargetRepositoryInterface::class, static fn () => new FakeBeasiswaPenerimaTargetRepository(
            mahasiswaAccountIdsByNim: ['A001' => 10],
            existingBeasiswaIds: [1 => true],
            existingTahunIds: [11 => true],
            headerSequenceValue: 1,
            detailSequenceValue: null,
        ));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:copy-beasiswa-penerima', ['--dry-run' => true])
            ->expectsOutputToContain('Copy beasiswa penerima completed.')
            ->expectsOutputToContain('source active header rows: 1')
            ->expectsOutputToContain('inserted detail rows: 0')
            ->assertExitCode(0);
    }

    public function test_command_returns_failure_on_runtime_exception(): void
    {
        $this->app->bind(BeasiswaPenerimaSourceReaderInterface::class, static fn () => new FakeBeasiswaPenerimaSourceReader([], []));
        $this->app->bind(BeasiswaPenerimaTargetRepositoryInterface::class, static fn () => new FakeBeasiswaPenerimaTargetRepository(existingHeaderRows: 1));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:copy-beasiswa-penerima')
            ->expectsOutputToContain('Target public.beasiswa_penerima harus kosong')
            ->assertExitCode(1);
    }
}
