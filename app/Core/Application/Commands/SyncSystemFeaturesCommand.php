<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\SystemCatalog\SystemFeatureCatalogSynchronizer;
use Illuminate\Console\Command;
use RuntimeException;

final class SyncSystemFeaturesCommand extends Command
{
    protected $signature = 'core:module:sync:system-features
        {--reset : Hapus seluruh data system_modules dan system_features sebelum sync}
        {--force : Konfirmasi untuk operasi reset destruktif}';

    protected $description = 'Sinkronkan katalog system_modules dan system_features dari struktur modul dan route repo.';

    public function __construct(
        private readonly SystemFeatureCatalogSynchronizer $synchronizer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $reset = (bool) $this->option('reset');
        if ($reset && ! (bool) $this->option('force')) {
            $this->warn('Gunakan --force bersama --reset untuk menghapus seluruh data katalog sistem sebelum sync.');

            return self::FAILURE;
        }

        try {
            $result = $this->synchronizer->synchronize($reset);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('System modules and features synchronized.');
        $this->line(sprintf('module_count: %d', $result->moduleCount));
        $this->line(sprintf('module_created_count: %d', $result->moduleCreatedCount));
        $this->line(sprintf('module_updated_count: %d', $result->moduleUpdatedCount));
        $this->line(sprintf('feature_count: %d', $result->featureCount));
        $this->line(sprintf('feature_created_count: %d', $result->featureCreatedCount));
        $this->line(sprintf('feature_updated_count: %d', $result->featureUpdatedCount));

        foreach ($result->warnings as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
