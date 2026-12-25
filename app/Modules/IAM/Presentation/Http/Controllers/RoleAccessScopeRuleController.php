<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\ReplaceRoleAccessScopeRulesAction;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Application\Services\IamEntityResolver;
use App\Modules\IAM\Presentation\Http\Requests\UpdateRoleAccessScopeRulesRequest;
use App\Modules\IAM\Presentation\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RoleAccessScopeRuleController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Role Access Scope Rule.';

    public function index(string $roleId, Request $request, IamEntityResolver $entities): JsonResponse
    {
        $role = $entities->roleAccessScopeRules($roleId);

        if ($role === null) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('viewAccessScopeRules', $role);

        return $this->success(
            RoleResource::make($role)->resolve($request)
        );
    }

    public function update(
        string $roleId,
        UpdateRoleAccessScopeRulesRequest $request,
        ReplaceRoleAccessScopeRulesAction $action,
        IamActorResolver $actors,
        IamEntityResolver $entities,
    ): JsonResponse {
        $role = $entities->roleAccessScopeRules($roleId);

        if ($role === null) {
            return $this->error('Role not found.', 404);
        }

        Gate::authorize('replaceAccessScopeRules', $role);

        return $this->success(
            RoleResource::make(
                $action->execute($role, $request->toData()['access_scope_type_ids'], $actors->actor($request))
            )->resolve($request),
            'Role access scope rules replaced successfully.'
        );
    }
}
