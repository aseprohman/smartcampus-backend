<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Http\Controllers\ApiController;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Actions\RefreshTokenAction;
use App\Modules\IAM\Application\Actions\RevokeTokenAction;
use App\Modules\IAM\Application\Services\IamRequestContextFactory;
use App\Modules\IAM\Presentation\Http\Requests\RefreshTokenRequest;
use Illuminate\Http\Request;

final class OAuthTokenController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk OAuth Token.';

    public function refresh(RefreshTokenRequest $request, RefreshTokenAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($request->toData(), $contextFactory->token($request)),
            'Token refreshed successfully.'
        );
    }

    public function revoke(Request $request, RevokeTokenAction $action, IamRequestContextFactory $contextFactory)
    {
        $token = trim((string) $request->input('token', ''));

        if ($token === '') {
            throw new ApiException('Token is required.', 422, ErrorCode::VALIDATION_ERROR->value, [
                'token' => ['The token field is required.'],
            ]);
        }

        return $this->success(
            $action($token, $contextFactory->token($request)),
            'Token revoked successfully.'
        );
    }

    public function destroy(Request $request, RevokeTokenAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->revoke($request, $action, $contextFactory);
    }
}
