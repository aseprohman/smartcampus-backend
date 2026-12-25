<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetOAuthClientListQuery
{
    public function __construct(
        private OAuthClientRepositoryInterface $clients
    ) {}

    public function execute(array $criteria = []): LengthAwarePaginator
    {
        return $this->clients->paginate(
            criteria: $criteria,
            perPage: max((int) ($criteria['per_page'] ?? 15), 1),
            page: max((int) ($criteria['page'] ?? 1), 1),
        );
    }
}
