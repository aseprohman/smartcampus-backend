<?php

namespace App\Modules\IAM\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface OAuthClientRepositoryInterface
{
    public function findById(string $id): ?Model;

    public function findByIdIncludingTrashed(string $id): ?Model;

    public function findByClientId(string $clientId): ?Model;

    public function findActiveByClientId(string $clientId): ?Model;

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;
}
