<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Str;

final readonly class IamAuditActorResolver
{
    public function resolve(?string $actorId, string $column): int|string|null
    {
        $normalizedActorId = trim((string) $actorId);

        if ($normalizedActorId === '') {
            return null;
        }

        if (! in_array($column, ['created_by', 'updated_by', 'deleted_by'], true)) {
            return $normalizedActorId;
        }

        if (ctype_digit($normalizedActorId)) {
            $integerId = filter_var($normalizedActorId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647],
            ]);

            if ($integerId === false) {
                return null;
            }

            $resolvedId = IamUsers::query()
                ->whereKey($integerId)
                ->value('id');

            return $resolvedId === null ? null : (int) $resolvedId;
        }

        if (! Str::isUuid($normalizedActorId)) {
            return null;
        }

        $resolvedId = IamUsers::query()
            ->where('uid', $normalizedActorId)
            ->value('id');

        return $resolvedId === null ? null : (int) $resolvedId;
    }
}
