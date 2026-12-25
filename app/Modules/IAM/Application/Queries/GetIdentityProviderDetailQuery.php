<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\IdentityProviderRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetIdentityProviderDetailQuery
{
    public function __construct(
        private IdentityProviderRepositoryInterface $providers
    ) {}

    public function execute(string $id, bool $withTrashed = false): ?Model
    {
        return $withTrashed
            ? $this->providers->findByIdIncludingTrashed(trim($id))
            : $this->providers->findById(trim($id));
    }
}
