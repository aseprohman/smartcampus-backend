<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\SessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetSessionListQuery
{
    public function __construct(
        private SessionRepositoryInterface $sessions
    ) {}

    public function execute(array $criteria = []): LengthAwarePaginator
    {
        return $this->sessions->paginate(
            criteria: $criteria,
            perPage: max((int) ($criteria['per_page'] ?? 15), 1),
            page: max((int) ($criteria['page'] ?? 1), 1),
        );
    }
}
