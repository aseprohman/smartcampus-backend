<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\CreateIdentityProviderAction;
use App\Modules\IAM\Application\Actions\DeleteIdentityProviderAction;
use App\Modules\IAM\Application\Actions\DisableIdentityProviderAction;
use App\Modules\IAM\Application\Actions\EnableIdentityProviderAction;
use App\Modules\IAM\Application\Actions\RestoreIdentityProviderAction;
use App\Modules\IAM\Application\Actions\TestIdentityProviderAction;
use App\Modules\IAM\Application\Actions\UpdateIdentityProviderAction;
use App\Modules\IAM\Application\Queries\GetIdentityProviderListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Presentation\Http\Requests\IndexIdentityProviderRequest;
use App\Modules\IAM\Presentation\Http\Requests\ManageIdentityProviderLifecycleRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreIdentityProviderRequest;
use App\Modules\IAM\Presentation\Http\Requests\TestIdentityProviderRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateIdentityProviderRequest;
use App\Modules\IAM\Presentation\Http\Resources\IdentityProviderResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class IdentityProviderController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Identity Provider.';

    public function index(IndexIdentityProviderRequest $request, GetIdentityProviderListQuery $providers)
    {
        $paginator = $providers->execute($request->toFilterData());

        return $this->paginated($paginator, array_map(
            fn (IamIdentityProviders $provider): array => IdentityProviderResource::make($provider)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(string $id, IamEntityResolver $entities)
    {
        $provider = $entities->identityProvider($id);
        Gate::authorize('view', $provider);

        return $this->success(IdentityProviderResource::make($provider)->resolve(request()));
    }

    public function store(StoreIdentityProviderRequest $request, CreateIdentityProviderAction $action, IamActorResolver $actors)
    {
        Gate::authorize('create', IamIdentityProviders::class);

        return $this->created(
            IdentityProviderResource::make(
                $action->execute($request->toData(), $actors->actorId($request))
            )->resolve($request)
        );
    }

    public function update(string $id, UpdateIdentityProviderRequest $request, UpdateIdentityProviderAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $provider = $entities->identityProvider($id);
        Gate::authorize('update', $provider);

        return $this->success(
            IdentityProviderResource::make(
                $action->execute($provider, $request->toData(), $actors->actorId($request))
            )->resolve($request),
            'Identity provider updated successfully.'
        );
    }

    public function enable(string $id, Request $request, EnableIdentityProviderAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $provider = $entities->identityProvider($id);
        Gate::authorize('enable', $provider);

        return $this->success(
            IdentityProviderResource::make(
                $action->execute($provider, $actors->actorId($request))
            )->resolve($request),
            'Identity provider enabled successfully.'
        );
    }

    public function disable(string $id, Request $request, DisableIdentityProviderAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $provider = $entities->identityProvider($id);
        Gate::authorize('disable', $provider);

        return $this->success(
            IdentityProviderResource::make(
                $action->execute($provider, $actors->actorId($request))
            )->resolve($request),
            'Identity provider disabled successfully.'
        );
    }

    public function destroy(string $id, ManageIdentityProviderLifecycleRequest $request, DeleteIdentityProviderAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $provider = $entities->identityProvider($id);
        Gate::authorize('delete', $provider);

        return $this->success(
            IdentityProviderResource::make(
                $action->execute($provider, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'Identity provider deleted successfully.'
        );
    }

    public function restore(string $id, ManageIdentityProviderLifecycleRequest $request, RestoreIdentityProviderAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $provider = $entities->identityProvider($id, true);
        Gate::authorize('restore', $provider);

        return $this->success(
            IdentityProviderResource::make(
                $action->execute($provider, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'Identity provider restored successfully.'
        );
    }

    public function test(TestIdentityProviderRequest $request, TestIdentityProviderAction $action, IamEntityResolver $entities)
    {
        if ($request->filled('identity_provider_id')) {
            $provider = $entities->identityProvider((string) $request->input('identity_provider_id'));
            Gate::authorize('test', $provider);
        }

        return $this->success(
            $action->execute($request->toData()),
            'Identity provider test completed successfully.'
        );
    }
}
