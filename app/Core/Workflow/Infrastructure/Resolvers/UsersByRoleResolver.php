<?php

namespace App\Core\Workflow\Infrastructure\Resolvers;

use App\Core\Workflow\Domain\Contracts\ActorResolverInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\ActorCandidate;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;
use Illuminate\Support\Facades\DB;

final class UsersByRoleResolver implements ActorResolverInterface
{
    public function code(): string
    {
        return 'iam.users_by_role';
    }

    public function validateParameters(array $parameters): void
    {
        if (! is_string($parameters['role_code'] ?? null) || trim($parameters['role_code']) === '') {
            throw new WorkflowException('role_code is required by iam.users_by_role.', 'INVALID_RESOLVER_PARAMETERS');
        }
    }

    public function resolve(ActorResolutionContext $context, array $parameters = []): ActorResolutionResult
    {
        $this->validateParameters($parameters);
        $roleCode = trim((string) $parameters['role_code']);
        $ids = DB::table('iam_users as users')
            ->join('iam_user_roles as user_roles', 'user_roles.id_iam_users', '=', 'users.id')
            ->join('iam_roles as roles', 'roles.id', '=', 'user_roles.id_iam_roles')
            ->where('roles.code', $roleCode)
            ->where('roles.status', 'active')
            ->where('users.status', 'active')
            ->distinct()
            ->orderBy('users.id')
            ->pluck('users.id');

        return new ActorResolutionResult($ids->map(
            static fn ($id): ActorCandidate => new ActorCandidate((int) $id, ['resolver' => 'iam.users_by_role', 'role_code' => $roleCode])
        )->all());
    }
}
