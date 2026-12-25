<?php

namespace App\Core\Application\Support\XlsImporter;

final readonly class XlsImportFailure
{
    /**
     * @param array<string, mixed> $row
     */
    public function __construct(
        public int $rowNumber,
        public string $error,
        public array $row,
    ) {}
}
