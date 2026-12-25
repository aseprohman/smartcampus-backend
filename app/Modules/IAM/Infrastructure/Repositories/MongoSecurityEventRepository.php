<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\SecurityEventRepositoryInterface;
use App\Modules\IAM\Infrastructure\Repositories\Concerns\InteractsWithMongoAuditDocuments;
use Illuminate\Pagination\LengthAwarePaginator;

final class MongoSecurityEventRepository implements SecurityEventRepositoryInterface
{
    use InteractsWithMongoAuditDocuments;

    private const SEARCHABLE_COLUMNS = [
        'event_id',
        'correlation_id',
        'actor.id',
        'actor.type',
        'entity.type',
        'entity.id',
        'event_type',
        'action',
        'status',
        'summary',
        'message',
        'source.ip_address',
        'source.user_agent',
    ];

    private const FILTERABLE_COLUMNS = [
        'event_id',
        'correlation_id',
        'actor_id',
        'actor_type',
        'entity_type',
        'entity_id',
        'event_type',
        'action',
        'status',
        'ip_address',
    ];

    private const SORTABLE_COLUMNS = [
        'event_id',
        'correlation_id',
        'actor_id',
        'actor_type',
        'entity_type',
        'entity_id',
        'event_type',
        'action',
        'status',
        'occurred_at',
        'created_at',
        'updated_at',
    ];

    public function search(
        ?string $search = null,
        array $filters = [],
        ?string $sortBy = null,
        string $sortDirection = 'desc',
        int $page = 1,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->searchMongoCollection(
            (string) config('audit.collections.security_events', 'security_events'),
            $search,
            $this->normalizeFilters($filters),
            $sortBy,
            $sortDirection,
            $page,
            $perPage,
            self::SEARCHABLE_COLUMNS,
            self::FILTERABLE_COLUMNS,
            self::SORTABLE_COLUMNS,
        );
    }

    private function normalizeFilters(array $filters): array
    {
        $filters['actor_id'] = $filters['actor_id'] ?? $filters['actor.id'] ?? null;
        $filters['actor_type'] = $filters['actor_type'] ?? $filters['actor.type'] ?? null;
        $filters['entity_id'] = $filters['entity_id'] ?? $filters['entity.id'] ?? null;
        $filters['entity_type'] = $filters['entity_type'] ?? $filters['entity.type'] ?? null;
        $filters['ip_address'] = $filters['ip_address'] ?? $filters['source.ip_address'] ?? null;

        return $filters;
    }
}
