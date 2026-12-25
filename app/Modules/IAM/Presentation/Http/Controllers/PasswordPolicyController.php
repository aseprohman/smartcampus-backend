<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ActivatePasswordPolicyAction;
use App\Modules\IAM\Application\Actions\CreatePasswordPolicyAction;
use App\Modules\IAM\Application\Actions\DeactivatePasswordPolicyAction;
use App\Modules\IAM\Application\Actions\DeletePasswordPolicyAction;
use App\Modules\IAM\Application\Actions\SetDefaultPasswordPolicyAction;
use App\Modules\IAM\Application\Actions\UpdatePasswordPolicyAction;
use App\Modules\IAM\Application\Queries\GetPasswordPolicyDetailQuery;
use App\Modules\IAM\Application\Queries\GetPasswordPolicyListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Domain\Contracts\PasswordPolicyRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Presentation\Http\Requests\IndexPasswordPolicyRequest;
use App\Modules\IAM\Presentation\Http\Requests\StorePasswordPolicyRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdatePasswordPolicyRequest;
use App\Modules\IAM\Presentation\Http\Resources\PasswordPolicyResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PasswordPolicyController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Password Policy.';

    public function index(IndexPasswordPolicyRequest $request, GetPasswordPolicyListQuery $passwordPolicies): JsonResponse
    {
        $paginator = $passwordPolicies->execute($request->toData());

        return $this->paginated(
            $paginator,
            array_map(
                fn (IamPasswordPolicies $passwordPolicy): array => PasswordPolicyResource::make($passwordPolicy)->resolve($request),
                $paginator->items()
            )
        );
    }

    public function show(string $passwordPolicyId, GetPasswordPolicyDetailQuery $passwordPolicies, Request $request): JsonResponse
    {
        $passwordPolicy = $passwordPolicies->execute($passwordPolicyId);

        if (! $passwordPolicy instanceof IamPasswordPolicies) {
            return $this->error('Password policy not found.', 404);
        }

        return $this->success(PasswordPolicyResource::make($passwordPolicy)->resolve($request));
    }

    public function showDefaultPolicy(PasswordPolicyRepositoryInterface $passwordPolicies, Request $request): JsonResponse
    {
        $passwordPolicy = $passwordPolicies->findDefault();

        if (! $passwordPolicy instanceof IamPasswordPolicies) {
            return $this->error('Password policy not found.', 404);
        }

        return $this->success(PasswordPolicyResource::make($passwordPolicy)->resolve($request));
    }

    public function showActiveDefaultPolicy(PasswordPolicyRepositoryInterface $passwordPolicies, Request $request): JsonResponse
    {
        $passwordPolicy = $passwordPolicies->findActiveDefault();

        if (! $passwordPolicy instanceof IamPasswordPolicies) {
            return $this->error('Password policy not found.', 404);
        }

        return $this->success(PasswordPolicyResource::make($passwordPolicy)->resolve($request));
    }

    public function store(StorePasswordPolicyRequest $request, CreatePasswordPolicyAction $action, IamActorResolver $actors): JsonResponse
    {
        Gate::authorize('create', IamPasswordPolicies::class);

        return $this->created(
            PasswordPolicyResource::make(
                $action->execute($request->toData(), $actors->actorId($request))
            )->resolve($request)
        );
    }

    public function update(
        string $passwordPolicyId,
        UpdatePasswordPolicyRequest $request,
        UpdatePasswordPolicyAction $action,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('update', $entities->passwordPolicy($passwordPolicyId));

        return $this->success(
            PasswordPolicyResource::make(
                $action->execute($passwordPolicyId, $request->toData(), $actors->actorId($request))
            )->resolve($request),
            'Password policy updated successfully.'
        );
    }

    public function destroy(
        string $passwordPolicyId,
        DeletePasswordPolicyAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('delete', $entities->passwordPolicy($passwordPolicyId));

        return $this->success(
            PasswordPolicyResource::make(
                $action->execute($passwordPolicyId, $actors->actorId($request))
            )->resolve($request),
            'Password policy deleted successfully.'
        );
    }

    public function setDefault(
        string $passwordPolicyId,
        SetDefaultPasswordPolicyAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('setDefault', $entities->passwordPolicy($passwordPolicyId));

        return $this->success(
            PasswordPolicyResource::make(
                $action->execute($passwordPolicyId, $actors->actorId($request))
            )->resolve($request),
            'Password policy set as default successfully.'
        );
    }

    public function activate(
        string $passwordPolicyId,
        ActivatePasswordPolicyAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('activate', $entities->passwordPolicy($passwordPolicyId));

        return $this->success(
            PasswordPolicyResource::make(
                $action->execute($passwordPolicyId, $actors->actorId($request))
            )->resolve($request),
            'Password policy activated successfully.'
        );
    }

    public function deactivate(
        string $passwordPolicyId,
        DeactivatePasswordPolicyAction $action,
        Request $request,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        Gate::authorize('deactivate', $entities->passwordPolicy($passwordPolicyId));

        return $this->success(
            PasswordPolicyResource::make(
                $action->execute($passwordPolicyId, $actors->actorId($request))
            )->resolve($request),
            'Password policy deactivated successfully.'
        );
    }
}
