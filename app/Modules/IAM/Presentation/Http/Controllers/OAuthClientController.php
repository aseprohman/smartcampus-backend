<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ActivateOAuthClientAction;
use App\Modules\IAM\Application\Actions\CreateOAuthClientAction;
use App\Modules\IAM\Application\Actions\DeactivateOAuthClientAction;
use App\Modules\IAM\Application\Actions\DeleteOAuthClientAction;
use App\Modules\IAM\Application\Actions\RestoreOAuthClientAction;
use App\Modules\IAM\Application\Actions\RevokeOAuthClientAction;
use App\Modules\IAM\Application\Actions\RotateOAuthClientSecretAction;
use App\Modules\IAM\Application\Actions\UpdateOAuthClientAction;
use App\Modules\IAM\Application\Queries\GetOAuthClientListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Presentation\Http\Requests\IndexOAuthClientRequest;
use App\Modules\IAM\Presentation\Http\Requests\ManageOAuthClientLifecycleRequest;
use App\Modules\IAM\Presentation\Http\Requests\RotateOAuthClientSecretRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreOAuthClientRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateOAuthClientRequest;
use App\Modules\IAM\Presentation\Http\Resources\OAuthClientResource;
use Illuminate\Support\Facades\Gate;

final class OAuthClientController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk OAuth Client.';

    public function index(IndexOAuthClientRequest $request, GetOAuthClientListQuery $clients)
    {
        $paginator = $clients->execute($request->toFilterData());

        return $this->paginated($paginator, array_map(
            fn (OAuthClient $client): array => OAuthClientResource::make($client)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(string $id, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('view', $client);

        return $this->success(OAuthClientResource::make($client)->resolve(request()));
    }

    public function store(StoreOAuthClientRequest $request, CreateOAuthClientAction $action, IamActorResolver $actors)
    {
        Gate::authorize('create', OAuthClient::class);
        $result = $action->execute($request->toData(), $actors->actorId($request));

        return $this->created([
            'client' => OAuthClientResource::make($result['client'])->resolve($request),
            'client_secret' => $result['client_secret'],
        ]);
    }

    public function update(string $id, UpdateOAuthClientRequest $request, UpdateOAuthClientAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('update', $client);

        return $this->success(
            OAuthClientResource::make(
                $action->execute($client, $request->toData(), $actors->actorId($request))
            )->resolve($request),
            'OAuth client updated successfully.'
        );
    }

    public function rotateSecret(string $id, RotateOAuthClientSecretRequest $request, RotateOAuthClientSecretAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('rotateSecret', $client);
        $result = $action->execute($client, $actors->actorId($request));

        return $this->success([
            'client' => OAuthClientResource::make($result['client'])->resolve($request),
            'client_secret' => $result['client_secret'],
        ], 'OAuth client secret rotated successfully.');
    }

    public function activate(string $id, ManageOAuthClientLifecycleRequest $request, ActivateOAuthClientAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('activate', $client);

        return $this->success(
            OAuthClientResource::make(
                $action->execute($client, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'OAuth client activated successfully.'
        );
    }

    public function deactivate(string $id, ManageOAuthClientLifecycleRequest $request, DeactivateOAuthClientAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('deactivate', $client);

        return $this->success(
            OAuthClientResource::make(
                $action->execute($client, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'OAuth client deactivated successfully.'
        );
    }

    public function revoke(string $id, ManageOAuthClientLifecycleRequest $request, RevokeOAuthClientAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('revoke', $client);

        return $this->success(
            OAuthClientResource::make(
                $action->execute($client, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'OAuth client revoked successfully.'
        );
    }

    public function destroy(string $id, ManageOAuthClientLifecycleRequest $request, DeleteOAuthClientAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id);
        Gate::authorize('delete', $client);

        return $this->success(
            OAuthClientResource::make(
                $action->execute($client, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'OAuth client deleted successfully.'
        );
    }

    public function restore(string $id, ManageOAuthClientLifecycleRequest $request, RestoreOAuthClientAction $action, IamActorResolver $actors, IamEntityResolver $entities)
    {
        $client = $entities->oauthClient($id, true);
        Gate::authorize('restore', $client);

        return $this->success(
            OAuthClientResource::make(
                $action->execute($client, $actors->actorId($request), $request->reason())
            )->resolve($request),
            'OAuth client restored successfully.'
        );
    }
}
