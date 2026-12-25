<?php

namespace Tests\Feature\Console;

use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikNormalizationRepositoryInterface;
use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikRow;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use Tests\Support\FakeTahunAkademikNormalizationRepository;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class NormalizeTahunAkademikIdsCommandTest extends TestCase
{
    public function test_command_prints_summary(): void
    {
        $this->app->bind(TahunAkademikNormalizationRepositoryInterface::class, static fn () => new FakeTahunAkademikNormalizationRepository(
            rows: [
                new TahunAkademikRow(2, 2025, 2026, 'GENAP'),
                new TahunAkademikRow(1, 2025, 2026, 'GANJIL'),
            ],
        ));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:normalize-tahun-akademik-ids', ['--dry-run' => true])
            ->expectsOutputToContain('Normalize tahun akademik completed.')
            ->expectsOutputToContain('dry run: yes')
            ->expectsOutputToContain('unique logical periods: 2')
            ->expectsOutputToContain('mapping rows written: 2')
            ->assertExitCode(0);
    }

    public function test_command_returns_failure_on_runtime_exception(): void
    {
        $this->app->bind(TahunAkademikNormalizationRepositoryInterface::class, static fn () => new FakeTahunAkademikNormalizationRepository(
            rows: [new TahunAkademikRow(1, 2025, 2026, 'GANJIL')],
            mappingRows: 1,
        ));
        $this->app->bind(TransactionManagerInterface::class, static fn () => new FakeTransactionManager());

        $this->artisan('core:data:normalize-tahun-akademik-ids')
            ->expectsOutputToContain('Target public.m_tahun_mapping harus kosong')
            ->assertExitCode(1);
    }
}
