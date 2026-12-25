<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Modules\IAM\Application\Actions\GetAuthorizationContextAction;
use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\LoginAction;
use App\Modules\IAM\Application\Actions\LogoutAction;
use App\Modules\IAM\Application\Actions\VerifyMfaAction;
use App\Modules\IAM\Application\Services\IamActivityLoggerService;
use App\Modules\IAM\Application\Services\IamRequestContextFactory;
use App\Modules\IAM\Presentation\Http\Requests\LoginRequest;
use App\Modules\IAM\Presentation\Http\Requests\VerifyMfaRequest;
use App\Modules\IAM\Presentation\Http\Resources\UserResource;
use Illuminate\Http\Request;

final class AuthController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Auth.';

    public function login(LoginRequest $request, LoginAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($request->toData(), $contextFactory->auth($request)),
            'Login processed successfully.'
        );
    }

    public function verifyMfa(VerifyMfaRequest $request, VerifyMfaAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($request->toData(), $contextFactory->auth($request)),
            'MFA verification processed successfully.'
        );
    }

    public function me(Request $request, IamActivityLoggerService $activityLogger)
    {
        $user = $request->user();

        if ($user === null) {
            return $this->error('Unauthenticated.', 401);
        }

        $user->loadMissing(['profile', 'roles', 'accessScopes.accessScopeType']);

        $activityLogger->log(
            action: 'iam.auth.me.view',
            actorId: (string) $user->getAuthIdentifier(),
            entityType: 'user',
            entityId: (string) $user->getAuthIdentifier(),
            metadata: [
                'route_name' => $request->route()?->getName(),
                'path' => $request->path(),
                'method' => strtoupper($request->method()),
            ],
            summary: 'Authenticated user profile viewed',
        );

        return $this->success(
            UserResource::make($user)->resolve($request),
            'Authenticated user retrieved successfully.'
        );
    }

    public function authorization(Request $request, GetAuthorizationContextAction $action)
    {
        $user = $request->user();

        if ($user === null) {
            return $this->error('Unauthenticated.', 401);
        }

        return $this->success(
            $action($user),
            'Authorization context retrieved successfully.'
        );
    }

    public function logout(Request $request, LogoutAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($contextFactory->logout($request)),
            'Logout processed successfully.'
        );
    }
}
