<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\RevokeSessionAction;
use App\Modules\IAM\Application\Queries\GetSessionDetailQuery;
use App\Modules\IAM\Application\Queries\GetSessionListQuery;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Presentation\Http\Requests\IndexSessionRequest;
use App\Modules\IAM\Presentation\Http\Resources\SessionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SessionController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Session.';

    public function __construct(
        private readonly RevokeSessionAction $revokeSession,
    ) {}

    public function index(IndexSessionRequest $request, GetSessionListQuery $sessions): JsonResponse
    {
        $paginator = $sessions->execute($request->toFilterData());

        return $this->paginated(
            $paginator,
            array_map(
                static fn (IamSessions $session): array => SessionResource::make($session)->resolve(),
                $paginator->items()
            )
        );
    }

    public function show(string $session, GetSessionDetailQuery $sessions): JsonResponse
    {
        $model = $sessions->execute($session);

        if (! $model instanceof IamSessions) {
            return $this->error('Session not found.', 404);
        }

        return $this->success(SessionResource::make($model)->resolve());
    }

    public function destroy(Request $request, string $session, GetSessionDetailQuery $sessions): JsonResponse
    {
        $model = $sessions->execute($session);

        if (! $model instanceof IamSessions) {
            return $this->error('Session not found.', 404);
        }

        $result = ($this->revokeSession)($model, [
            'actor_id' => (string) ($request->user()?->getAuthIdentifier() ?? ''),
            'correlation_id' => $request->headers->get('X-Request-Id'),
        ]);

        return $this->success(SessionResource::make($result['session'])->resolve());
    }
}
