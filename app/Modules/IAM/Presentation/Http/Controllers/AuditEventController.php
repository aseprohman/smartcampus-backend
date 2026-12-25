<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Queries\SearchAuditEventsQuery;
use App\Modules\IAM\Application\Services\IamActivityLoggerService;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Presentation\Http\Requests\IndexAuditEventRequest;
use App\Modules\IAM\Presentation\Http\Resources\AuditEventResource;
use Illuminate\Http\JsonResponse;

final class AuditEventController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Audit Event.';

    public function __construct(
        private readonly SearchAuditEventsQuery $auditEvents,
        private readonly IamActivityLoggerService $activityLogger,
    ) {}

    public function index(IndexAuditEventRequest $request, IamActorResolver $actors): JsonResponse
    {
        $data = $request->toData();

        $paginator = $this->auditEvents->execute($data->toArray());

        $this->activityLogger->log(
            action: 'iam.audit_events.index.view',
            actorId: $actors->actorId($request),
            entityType: 'audit_event',
            metadata: [
                'route_name' => $request->route()?->getName(),
                'path' => $request->path(),
                'method' => strtoupper($request->method()),
                'search_present' => $data->search !== null,
                'filter_keys' => array_keys($data->filters),
                'sort_by' => $data->sortBy,
                'sort_direction' => $data->sortDirection,
                'page' => $data->page,
                'per_page' => $data->perPage,
            ],
            summary: 'Audit event list viewed',
        );

        return $this->paginated(
            $paginator,
            array_map(
                static fn ($auditEvent): array => AuditEventResource::make($auditEvent)->resolve(),
                $paginator->items()
            )
        );
    }
}
