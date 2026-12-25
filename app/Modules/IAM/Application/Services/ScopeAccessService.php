<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoleAccessScopeRules;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserAccessScopes;
use Illuminate\Support\Arr;

final readonly class ScopeAccessService
{
    public function evaluate(string $userId, array $roleIds, array $context = []): array
    {
        $userId = trim($userId);
        $roleIds = $this->normalizeIds($roleIds);
        $context = $this->normalizeContext($context);

        if ($userId === '' || $roleIds === []) {
            return [
                'allowed' => true,
                'reason' => 'no_scope_rules',
                'required_scope_types' => [],
                'matched_scope_types' => [],
                'missing_scope_types' => [],
                'context' => $context,
            ];
        }

        $scopeTypes = $this->requiredScopeTypes($roleIds);

        if ($scopeTypes === []) {
            return [
                'allowed' => true,
                'reason' => 'no_scope_rules',
                'required_scope_types' => [],
                'matched_scope_types' => [],
                'missing_scope_types' => [],
                'context' => $context,
            ];
        }

        $userScopes = $this->userScopeValues($userId, array_column($scopeTypes, 'id'));
        $matchedScopeTypes = [];
        $missingScopeTypes = [];

        foreach ($scopeTypes as $scopeType) {
            $candidateValues = $this->candidateValuesForScopeType($scopeType, $context, count($scopeTypes));
            $actualValues = $userScopes[$scopeType['id']] ?? [];

            if ($candidateValues === [] || array_intersect($candidateValues, $actualValues) === []) {
                $missingScopeTypes[] = [
                    'id' => $scopeType['id'],
                    'code' => $scopeType['code'],
                ];

                continue;
            }

            $matchedScopeTypes[] = [
                'id' => $scopeType['id'],
                'code' => $scopeType['code'],
            ];
        }

        return [
            'allowed' => $missingScopeTypes === [],
            'reason' => $missingScopeTypes === [] ? 'scope_match' : 'scope_mismatch',
            'required_scope_types' => $scopeTypes,
            'matched_scope_types' => $matchedScopeTypes,
            'missing_scope_types' => $missingScopeTypes,
            'context' => $context,
        ];
    }

    public function allows(string $userId, array $roleIds, array $context = []): bool
    {
        return (bool) ($this->evaluate($userId, $roleIds, $context)['allowed'] ?? false);
    }

    /**
     * @return array<int, array{id: string, code: string}>
     */
    private function requiredScopeTypes(array $roleIds): array
    {
        $scopeTypes = IamRoleAccessScopeRules::query()
            ->whereIn('id_iam_roles', $this->normalizeIds($roleIds))
            ->with('accessScopeType:id,code')
            ->get()
            ->map(function (IamRoleAccessScopeRules $rule): ?array {
                $scopeType = $rule->accessScopeType;

                if ($scopeType === null) {
                    return null;
                }

                return [
                    'id' => (string) $scopeType->id,
                    'code' => (string) $scopeType->code,
                ];
            })
            ->filter()
            ->unique('id')
            ->values()
            ->all();

        return $scopeTypes;
    }

    /**
     * @param  array<int, string>  $scopeTypeIds
     * @return array<string, array<int, string>>
     */
    private function userScopeValues(string $userId, array $scopeTypeIds): array
    {
        if ($scopeTypeIds === []) {
            return [];
        }

        $scopes = IamUserAccessScopes::query()
            ->forUser($userId)
            ->whereIn('id_iam_access_scope_types', $scopeTypeIds)
            ->get(['id_iam_access_scope_types', 'scope_value']);

        $grouped = [];

        foreach ($scopes as $scope) {
            $grouped[(string) $scope->id_iam_access_scope_types][] = (string) $scope->scope_value;
        }

        foreach ($grouped as $scopeTypeId => $values) {
            $grouped[$scopeTypeId] = array_values(array_unique(array_filter($values, static fn (string $value): bool => trim($value) !== '')));
        }

        return $grouped;
    }

    /**
     * @return array<int, string>
     */
    private function candidateValuesForScopeType(array $scopeType, array $context, int $requiredCount): array
    {
        $candidateValues = [];
        $scopeTypeId = (string) ($scopeType['id'] ?? '');
        $scopeTypeCode = (string) ($scopeType['code'] ?? '');

        $scopeValues = Arr::get($context, 'scope_values', []);
        if (is_array($scopeValues)) {
            if (array_key_exists($scopeTypeId, $scopeValues)) {
                $candidateValues = array_merge($candidateValues, $this->toValueArray($scopeValues[$scopeTypeId]));
            }

            if ($scopeTypeCode !== '' && array_key_exists($scopeTypeCode, $scopeValues)) {
                $candidateValues = array_merge($candidateValues, $this->toValueArray($scopeValues[$scopeTypeCode]));
            }
        }

        $scopes = Arr::get($context, 'scopes', []);
        if (is_array($scopes)) {
            foreach ($scopes as $scope) {
                if (! is_array($scope)) {
                    continue;
                }

                $matchesType = false;

                if (($scope['access_scope_type_id'] ?? null) !== null && (string) $scope['access_scope_type_id'] === $scopeTypeId) {
                    $matchesType = true;
                }

                if (($scope['access_scope_type_code'] ?? null) !== null && $scopeTypeCode !== '' && (string) $scope['access_scope_type_code'] === $scopeTypeCode) {
                    $matchesType = true;
                }

                if ($matchesType) {
                    $candidateValues = array_merge(
                        $candidateValues,
                        $this->toValueArray($scope['scope_value'] ?? null),
                        $this->toValueArray($scope['values'] ?? null)
                    );
                }
            }
        }

        if ($candidateValues === []) {
            if ($requiredCount === 1) {
                $candidateValues = array_merge(
                    $candidateValues,
                    $this->toValueArray(Arr::get($context, 'scope_value')),
                    $this->toValueArray(Arr::get($context, 'value'))
                );
            }
        }

        return array_values(array_unique(array_filter(array_map('strval', $candidateValues), static fn (string $value): bool => trim($value) !== '')));
    }

    /**
     * @return array<int, string>
     */
    private function normalizeIds(array $ids): array
    {
        $ids = array_map(static fn (mixed $value): string => trim((string) $value), $ids);
        $ids = array_values(array_filter($ids, static fn (string $value): bool => $value !== ''));

        return array_values(array_unique($ids));
    }

    private function normalizeContext(array $context): array
    {
        if ($context === []) {
            return [];
        }

        ksort($context);

        $normalized = [];

        foreach ($context as $key => $value) {
            $normalized[(string) $key] = $this->normalizeContextValue($value);
        }

        return $normalized;
    }

    private function normalizeContextValue(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $this->normalizeScalar($value);
        }

        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => $this->normalizeContextValue($item), $value);
        }

        ksort($value);

        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[(string) $key] = $this->normalizeContextValue($item);
        }

        return $normalized;
    }

    private function normalizeScalar(mixed $value): mixed
    {
        if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
            return $value;
        }

        return trim((string) $value);
    }

    /**
     * @return array<int, string>
     */
    private function toValueArray(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (! is_array($value)) {
            $value = [$value];
        }

        $values = [];

        foreach ($value as $item) {
            if (is_array($item)) {
                $values = array_merge($values, $this->toValueArray($item));

                continue;
            }

            $item = trim((string) $item);

            if ($item !== '') {
                $values[] = $item;
            }
        }

        return $values;
    }
}
