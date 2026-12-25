<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Application\DTO\IndexPasswordPolicyData;
use App\Modules\IAM\Domain\Contracts\PasswordPolicyRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetPasswordPolicyListQuery
{
    public function __construct(
        private PasswordPolicyRepositoryInterface $passwordPolicies
    ) {}

    public function execute(array|IndexPasswordPolicyData $criteria = []): LengthAwarePaginator
    {
        $data = $criteria instanceof IndexPasswordPolicyData
            ? $criteria
            : new IndexPasswordPolicyData(
                search: $criteria['search'] ?? null,
                filters: is_array($criteria['filters'] ?? null) ? $criteria['filters'] : [],
                sortBy: $criteria['sort_by'] ?? null,
                sortDirection: strtolower((string) ($criteria['sort_direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc',
                page: max((int) ($criteria['page'] ?? 1), 1),
                perPage: max((int) ($criteria['per_page'] ?? 15), 1),
            );

        return $this->passwordPolicies->paginate(
            criteria: [
                'search' => $data->search,
                ...$data->filters,
                'sort_by' => $data->sortBy,
                'sort_direction' => $data->sortDirection,
            ],
            perPage: $data->perPage,
            page: $data->page,
        );
    }
}
