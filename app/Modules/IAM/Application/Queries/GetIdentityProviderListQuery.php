<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\IdentityProviderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetIdentityProviderListQuery
{
    public function __construct(
        private IdentityProviderRepositoryInterface $providers
    ) {}

    public function execute(array $criteria = []): LengthAwarePaginator
    {
        return $this->providers->paginate(
            criteria: $criteria,
            perPage: max((int) ($criteria['per_page'] ?? 15), 1),
            page: max((int) ($criteria['page'] ?? 1), 1),
        );
    }
}
