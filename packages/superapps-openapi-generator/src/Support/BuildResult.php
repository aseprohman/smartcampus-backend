<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Support;

final readonly class BuildResult
{
    /**
     * @param array<string,mixed> $document
     * @param list<array<string,mixed>> $endpoints
     * @param list<string> $warnings
     * @param list<string> $errors
     */
    public function __construct(
        public array $document,
        public array $endpoints,
        public array $warnings,
        public array $errors,
    ) {}
}
