<?php

namespace App\Modules\Akademik\Application\DTO\Kurikulum;

final readonly class UpdateObeRpsPertemuanData
{
    /**
     * @param array<string, mixed> $attributes
     * @param list<int>|null $cpmkSubcpmkIds
     */
    public function __construct(
        public array $attributes = [],
        public ?string $cpmkSubcpmkMode = null,
        public ?array $cpmkSubcpmkIds = null,
    ) {}
}
