<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class ResetIamRouteCatalogCommand extends Command
{
    protected $signature = 'iam:routes:reset-catalog';

    protected $description = 'Invalidate IAM route catalog cache key iam:routes:catalog.';

    public function __construct(
        private readonly IamCacheService $cacheService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $cacheKey = $this->cacheService->routeCatalogCacheKey();
        $existed = Cache::has($cacheKey);

        $this->cacheService->invalidateRoutePermissions();

        $summary = [
            'cache_key' => $cacheKey,
            'existed' => $existed,
            'invalidated' => ! Cache::has($cacheKey),
        ];

        $this->line(json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
