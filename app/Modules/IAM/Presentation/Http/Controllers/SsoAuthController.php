<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Http\Controllers\ApiController;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Actions\HandleSsoCallbackAction;
use App\Modules\IAM\Application\Actions\StartSsoLoginAction;
use App\Modules\IAM\Application\Services\IamRequestContextFactory;
use App\Modules\IAM\Domain\Contracts\IdentityProviderRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Presentation\Http\Requests\MobileSsoCallbackRequest;
use App\Modules\IAM\Presentation\Http\Requests\SsoCallbackRequest;
use App\Modules\IAM\Presentation\Http\Requests\StartSsoLoginRequest;
use App\Modules\IAM\Presentation\Http\Resources\IdentityProviderResource;
use Illuminate\Http\Request;

final class SsoAuthController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Sso Auth.';

    public function __construct(
        private readonly IdentityProviderRepositoryInterface $providers,
    ) {}

    public function providers(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), (int) config('core.api.max_per_page', 100));
        $page = max((int) $request->query('page', 1), 1);

        $paginator = $this->providers->paginate(
            criteria: [
                'active' => true,
                'sort_by' => $request->query('sort_by'),
                'sort_direction' => $request->query('sort_direction'),
            ],
            perPage: $perPage,
            page: $page,
        );

        return $this->paginated($paginator, array_map(
            fn (IamIdentityProviders $provider): array => IdentityProviderResource::make($provider)->resolve($request),
            $paginator->items()
        ));
    }

    public function authorize(StartSsoLoginRequest $request, StartSsoLoginAction $action, string $providerCode, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($providerCode, $request->toData(), $contextFactory->sso($request))->toResponseArray(),
            'SSO authorization started successfully.'
        );
    }

    public function redirect(StartSsoLoginRequest $request, StartSsoLoginAction $action, IamRequestContextFactory $contextFactory)
    {
        $providerCode = strtolower(trim((string) $request->input('provider_code')));

        if ($providerCode === '') {
            throw new ApiException('Provider code is required.', 422, ErrorCode::VALIDATION_ERROR->value, [
                'provider_code' => ['The provider code field is required.'],
            ]);
        }

        return $this->success(
            $action($providerCode, $request->toData(), $contextFactory->sso($request))->toResponseArray(),
            'SSO authorization started successfully.'
        );
    }

    public function callback(string $providerCode, SsoCallbackRequest $request, HandleSsoCallbackAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($providerCode, $request->toData(), $contextFactory->sso($request)),
            'SSO callback processed successfully.'
        );
    }

    public function mobileCallback(string $providerCode, MobileSsoCallbackRequest $request, HandleSsoCallbackAction $action, IamRequestContextFactory $contextFactory)
    {
        return $this->success(
            $action($providerCode, $request->toData(), $contextFactory->sso($request)),
            'SSO mobile callback processed successfully.'
        );
    }

    public function legacyCallback(SsoCallbackRequest $request, HandleSsoCallbackAction $action, IamRequestContextFactory $contextFactory)
    {
        $providerCode = strtolower(trim((string) $request->input('provider_code')));

        if ($providerCode === '') {
            throw new ApiException('Provider code is required.', 422, ErrorCode::VALIDATION_ERROR->value, [
                'provider_code' => ['The provider code field is required.'],
            ]);
        }

        return $this->success(
            $action($providerCode, $request->toData(), $contextFactory->sso($request)),
            'SSO callback processed successfully.'
        );
    }
}
