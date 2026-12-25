<?php

namespace App\Core\Application\Support\SystemCatalog;

final class SystemFeatureSyncResult
{
    /**
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public readonly int $moduleCount,
        public readonly int $moduleCreatedCount,
        public readonly int $moduleUpdatedCount,
        public readonly int $featureCount,
        public readonly int $featureCreatedCount,
        public readonly int $featureUpdatedCount,
        public readonly array $warnings = [],
    ) {
    }
}
