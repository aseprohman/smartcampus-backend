<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Queries\SearchSecurityEventsQuery;
use App\Modules\IAM\Application\Services\IamActivityLoggerService;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Presentation\Http\Requests\IndexSecurityEventRequest;
use App\Modules\IAM\Presentation\Http\Resources\SecurityEventResource;
use Illuminate\Http\JsonResponse;

final class SecurityEventController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Security Event.';

    public function __construct(
        private readonly SearchSecurityEventsQuery $securityEvents,
        private readonly IamActivityLoggerService $activityLogger,
    ) {}

    public function index(IndexSecurityEventRequest $request, IamActorResolver $actors): JsonResponse
    {
        $data = $request->toData();

        $paginator = $this->securityEvents->execute($data->toArray());

        $this->activityLogger->log(
            action: 'iam.security_events.index.view',
            actorId: $actors->actorId($request),
            entityType: 'security_event',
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
            summary: 'Security event list viewed',
        );

        return $this->paginated(
            $paginator,
            array_map(
                static fn ($securityEvent): array => SecurityEventResource::make($securityEvent)->resolve(),
                $paginator->items()
            )
        );
    }
}
