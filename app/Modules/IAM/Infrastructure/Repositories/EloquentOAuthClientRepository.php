<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class EloquentOAuthClientRepository implements OAuthClientRepositoryInterface
{
    private const SEARCHABLE_COLUMNS = [
        'id',
        'name',
        'provider',
    ];

    private const SORT_ALLOWLIST = [
        'id',
        'name',
        'provider',
        'revoked',
        'created_at',
        'updated_at',
    ];

    public function findById(string $id): ?OAuthClient
    {
        return OAuthClient::query()->find($id);
    }

    public function findByIdIncludingTrashed(string $id): ?OAuthClient
    {
        return OAuthClient::query()->find($id);
    }

    public function findByClientId(string $clientId): ?OAuthClient
    {
        if (! Str::isUuid($clientId)) {
            return null;
        }

        return OAuthClient::query()
            ->where('id', $clientId)
            ->first();
    }

    public function findActiveByClientId(string $clientId): ?OAuthClient
    {
        if (! Str::isUuid($clientId)) {
            return null;
        }

        return OAuthClient::query()
            ->active()
            ->notRevoked()
            ->notExpired()
            ->where('id', $clientId)
            ->first();
    }

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = OAuthClient::query();
        $this->applyCriteria($query, $criteria);

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applyCriteria(Builder $query, array $criteria): void
    {
        $search = trim((string) ($criteria['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $nested) use ($search): void {
                foreach (self::SEARCHABLE_COLUMNS as $column) {
                    $nested->orWhere($column, 'ilike', "%{$search}%");
                }
            });
        }

        if (! empty($criteria['client_id'])) {
            $query->where('id', (string) $criteria['client_id']);
        }

        if (array_key_exists('revoked', $criteria) && $criteria['revoked'] !== null) {
            $this->applyRevokedFilter($query, $this->toBoolean($criteria['revoked']));
        }

        if (! empty($criteria['provider'])) {
            $query->where('provider', (string) $criteria['provider']);
        }

        if (array_key_exists('active', $criteria) && $criteria['active'] !== null) {
            $this->applyActiveFilter($query, $this->toBoolean($criteria['active']));
        }

        $sortBy = $this->resolveSortColumn($criteria['sort_by'] ?? null, 'name');
        $sortDirection = $this->resolveSortDirection($criteria['sort_direction'] ?? null);

        $query->reorder($sortBy, $sortDirection);
    }

    private function applyActiveFilter(Builder $query, bool $active): void
    {
        if ($active) {
            $query->active()
                ->notRevoked();

            return;
        }

        $query->where('revoked', true);
    }

    private function applyRevokedFilter(Builder $query, bool $revoked): void
    {
        $query->where('revoked', $revoked);
    }

    private function resolveSortColumn(mixed $value, string $default): string
    {
        $candidate = is_string($value) ? $value : $default;

        return in_array($candidate, self::SORT_ALLOWLIST, true) ? $candidate : $default;
    }

    private function resolveSortDirection(mixed $value): string
    {
        return strtolower((string) $value) === 'desc' ? 'desc' : 'asc';
    }

    private function toBoolean(mixed $value): bool
    {
        $parsed = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $parsed ?? false;
    }
}
