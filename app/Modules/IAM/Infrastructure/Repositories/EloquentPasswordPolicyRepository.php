<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\PasswordPolicyRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentPasswordPolicyRepository implements PasswordPolicyRepositoryInterface
{
    private const SEARCHABLE_COLUMNS = [
        'code',
        'name',
        'description',
    ];

    private const SORT_ALLOWLIST = [
        'code',
        'name',
        'status',
        'is_default',
        'min_length',
        'max_age_days',
        'created_at',
        'updated_at',
    ];

    public function findById(string $id): ?IamPasswordPolicies
    {
        return IamPasswordPolicies::query()->find($id);
    }

    public function findByCode(string $code): ?IamPasswordPolicies
    {
        return IamPasswordPolicies::query()
            ->where('code', $code)
            ->first();
    }

    public function findDefault(): ?IamPasswordPolicies
    {
        return IamPasswordPolicies::query()
            ->default()
            ->first();
    }

    public function findActiveDefault(): ?IamPasswordPolicies
    {
        return IamPasswordPolicies::query()
            ->active()
            ->default()
            ->first();
    }

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = IamPasswordPolicies::query();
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

        if (! empty($criteria['code'])) {
            $query->where('code', (string) $criteria['code']);
        }

        if (! empty($criteria['status'])) {
            $query->where('status', (string) $criteria['status']);
        }

        if (array_key_exists('is_default', $criteria) && $criteria['is_default'] !== null) {
            $query->where('is_default', $this->toBoolean($criteria['is_default']));
        }

        if (array_key_exists('active', $criteria) && $criteria['active'] !== null) {
            $active = $this->toBoolean($criteria['active']);

            $active ? $query->active() : $query->where('status', '!=', 'active');
        }

        if (! empty($criteria['include_trashed'])) {
            $query->withTrashed();
        } elseif (! empty($criteria['only_trashed'])) {
            $query->onlyTrashed();
        }

        $sortBy = $this->resolveSortColumn($criteria['sort_by'] ?? null, 'name');
        $sortDirection = $this->resolveSortDirection($criteria['sort_direction'] ?? null);

        $query->reorder($sortBy, $sortDirection);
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
