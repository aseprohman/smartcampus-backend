<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\SessionRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class EloquentSessionRepository implements SessionRepositoryInterface
{
    private const SEARCHABLE_COLUMNS = [
        'guard',
        'status',
        'device_name',
        'ip_address',
    ];

    private const SORT_ALLOWLIST = [
        'guard',
        'status',
        'last_activity_at',
        'expires_at',
        'revoked_at',
        'created_at',
        'updated_at',
    ];

    public function findById(string $id): ?IamSessions
    {
        return IamSessions::query()->find($id);
    }

    public function findByTokenHash(string $tokenHash): ?IamSessions
    {
        return IamSessions::query()
            ->where('token_hash', $tokenHash)
            ->first();
    }

    public function findByCorrelationId(string $correlationId): Collection
    {
        return IamSessions::query()
            ->where('correlation_id', $correlationId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function findActiveByTokenHash(string $tokenHash): ?IamSessions
    {
        return IamSessions::query()
            ->active()
            ->where('expires_at', '>', now())
            ->where('token_hash', $tokenHash)
            ->first();
    }

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = IamSessions::query();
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

        if (! empty($criteria['user_id'])) {
            $query->where('id_iam_users', (int) $criteria['user_id']);
        }

        if (! empty($criteria['client_id'])) {
            $query->where('id_oauth_clients', (string) $criteria['client_id']);
        }

        if (! empty($criteria['guard'])) {
            $query->where('guard', (string) $criteria['guard']);
        }

        if (! empty($criteria['status'])) {
            $query->where('status', (string) $criteria['status']);
        }

        if (! empty($criteria['correlation_id'])) {
            $query->where('correlation_id', (string) $criteria['correlation_id']);
        }

        if (array_key_exists('active', $criteria) && $criteria['active'] !== null) {
            $active = $this->toBoolean($criteria['active']);

            if ($active) {
                $query->active()
                    ->where('expires_at', '>', now());

                return;
            }

            $query->where(function (Builder $nested): void {
                $nested->where('status', '!=', 'active')
                    ->orWhereNotNull('revoked_at')
                    ->orWhere('expires_at', '<=', now());
            });
        }

        if (array_key_exists('revoked', $criteria) && $criteria['revoked'] !== null) {
            $this->applyRevokedFilter($query, $this->toBoolean($criteria['revoked']));
        }

        if (array_key_exists('expired', $criteria) && $criteria['expired'] !== null) {
            $this->applyExpiredFilter($query, $this->toBoolean($criteria['expired']));
        }

        $sortBy = $this->resolveSortColumn($criteria['sort_by'] ?? null, 'last_activity_at');
        $sortDirection = $this->resolveSortDirection($criteria['sort_direction'] ?? null);

        $query->reorder($sortBy, $sortDirection);
    }

    private function applyRevokedFilter(Builder $query, bool $revoked): void
    {
        $revoked ? $query->whereNotNull('revoked_at') : $query->whereNull('revoked_at');
    }

    private function applyExpiredFilter(Builder $query, bool $expired): void
    {
        $expired
            ? $query->whereNotNull('expires_at')->where('expires_at', '<', now())
            : $query->where('expires_at', '>', now());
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
