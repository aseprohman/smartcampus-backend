<?php

namespace App\Core\Workflow\Domain\Contracts;

use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;

interface ActorResolverInterface
{
    public function code(): string;

    /** @param array<string, mixed> $parameters */
    public function validateParameters(array $parameters): void;

    /** @param array<string, mixed> $parameters */
    public function resolve(ActorResolutionContext $context, array $parameters = []): ActorResolutionResult;
}
