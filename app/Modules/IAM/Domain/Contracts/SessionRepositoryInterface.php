<?php

namespace App\Modules\IAM\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface SessionRepositoryInterface
{
    public function findById(string $id): ?Model;

    public function findByTokenHash(string $tokenHash): ?Model;

    /**
     * @return Collection<int, Model>
     */
    public function findByCorrelationId(string $correlationId): Collection;

    public function findActiveByTokenHash(string $tokenHash): ?Model;

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator;
}
