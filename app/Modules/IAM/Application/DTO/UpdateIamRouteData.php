<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateIamRouteData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}