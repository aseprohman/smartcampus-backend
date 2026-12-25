<?php

namespace App\Core\Application\Support\XlsImporter;

final readonly class XlsImportRequest
{
    /**
     * @param array<string, mixed> $mapping
     */
    public function __construct(
        public string $filename,
        public array $mapping,
    ) {}
}
