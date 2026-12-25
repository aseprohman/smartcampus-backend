<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\UpdateIamRoutesAction;
use App\Modules\IAM\Presentation\Http\Requests\UpdateIamRouteRequest;
use App\Modules\IAM\Application\Queries\GetIamRoutesDetailQuery;
use App\Modules\IAM\Application\Queries\GetIamRoutesListQuery;
use App\Modules\IAM\Presentation\Http\Requests\IndexIamRouteRequest;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Presentation\Http\Resources\IamRouteResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RoutesController extends ApiController
{
    public function index(
        IndexIamRouteRequest $request,
        GetIamRoutesListQuery $query
    ): JsonResponse
    {
        //die('rrrr');
        Gate::authorize('viewAny', IamRoutes::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (IamRoutes $model): array => IamRouteResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $iamRouteId,
        GetIamRoutesDetailQuery $query
    ): JsonResponse
    {
        $model = $query->execute($iamRouteId);

        if (! $model instanceof IamRoutes) {
            return $this->error('IamRoute not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(IamRouteResource::make($model)->resolve(request()));
    }

    public function update(
        string $iamRouteId,
        UpdateIamRouteRequest $request,
        GetIamRoutesDetailQuery $query,
        UpdateIamRoutesAction $action,
    ): JsonResponse {
        //die('test code');
        $model = $query->execute($iamRouteId);
        //dd($model);
        if (! $model instanceof IamRoutes) {
            return $this->error('IamRoute not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            IamRouteResource::make(
                $action->execute(
                    (string) $iamRouteId,
                    $request->toData(),
                    $request->header('X-Request-Id')
                )
            )->resolve($request),
            'IamRoute updated successfully.'
        );
    }
}