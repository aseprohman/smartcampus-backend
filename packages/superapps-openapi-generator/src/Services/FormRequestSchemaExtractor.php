<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;
use ReflectionClass;
use Stringable;
use Throwable;

final class FormRequestSchemaExtractor
{
    /** @return array<string,mixed> */
    public function schema(string $requestClass): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [],
            'additionalProperties' => false,
            'x-source-request' => $requestClass,
        ];

        foreach ($this->rules($requestClass) as $field => $ruleSet) {
            if ($this->isSensitive((string) $field)) {
                continue;
            }

            $normalizedRules = $this->normalizeRules($ruleSet);
            if ($this->isProhibited($normalizedRules)) {
                continue;
            }

            $this->insertFieldSchema(
                schema: $schema,
                field: (string) $field,
                propertySchema: $this->propertySchema((string) $field, $normalizedRules, $ruleSet),
                required: in_array('required', $normalizedRules, true),
            );
        }

        $this->finalizeObjectSchema($schema);

        $schema = $this->mergeSchemaOverride($requestClass, $schema);

        return $schema;
    }

    /** @return array<string,mixed> */
    private function rules(string $requestClass): array
    {
        try {
            $request = app($requestClass);
            if ($request instanceof FormRequest) {
                $request->setContainer(app());

                return method_exists($request, 'rules') ? (array) $request->rules() : [];
            }
        } catch (Throwable) {
            // Fall through to static-safe fallback below.
        }

        try {
            $reflection = new ReflectionClass($requestClass);
            $instance = $reflection->newInstanceWithoutConstructor();
            if (method_exists($instance, 'rules')) {
                return (array) $instance->rules();
            }
        } catch (Throwable) {
            return [];
        }

        return [];
    }

    /** @param mixed $ruleSet @return list<string> */
    private function normalizeRules(mixed $ruleSet): array
    {
        if (is_string($ruleSet)) {
            return array_values(array_filter(array_map('trim', explode('|', $ruleSet))));
        }

        if (! is_array($ruleSet)) {
            return [(string) $ruleSet];
        }

        return collect($ruleSet)
            ->map(function (mixed $rule): string {
                if (is_string($rule)) {
                    return $rule;
                }
                if ($rule instanceof Enum) {
                    return (string) $rule;
                }
                if ($rule instanceof In) {
                    return (string) $rule;
                }
                if ($rule instanceof Stringable) {
                    return (string) $rule;
                }

                return class_basename($rule);
            })
            ->values()
            ->all();
    }

    /** @param list<string> $rules @return array<string,mixed> */
    private function propertySchema(string $field, array $rules, mixed $rawRuleSet = null): array
    {
        $type = 'string';
        $format = null;
        $nullable = in_array('nullable', $rules, true);
        $schema = [];
        $isBinary = false;
        $isJsonObject = false;

        foreach ($rules as $rule) {
            $name = strtolower(strtok($rule, ':') ?: $rule);
            $payload = str_contains($rule, ':') ? substr($rule, strpos($rule, ':') + 1) : null;

            match ($name) {
                'integer', 'int' => $type = 'integer',
                'numeric', 'decimal' => $type = 'number',
                'boolean', 'bool', 'accepted' => $type = 'boolean',
                'array' => $type = 'array',
                'object' => $type = 'object',
                'file', 'image' => [$type, $format, $isBinary] = ['string', 'binary', true],
                'date' => $format = str_ends_with(strtolower($field), '_at') ? 'date-time' : 'date',
                'datetime', 'date_format' => $format = 'date-time',
                'email' => $format = 'email',
                'uuid' => $format = 'uuid',
                'url' => $format = 'uri',
                'min' => $this->applyMin($schema, $type, $payload),
                'max' => $this->applyMax($schema, $type, $payload),
                'size' => $this->applySize($schema, $type, $payload),
                'in', 'enum' => $this->applyEnum($schema, $payload),
                'exists' => $this->applyExists($schema, $payload),
                'unique' => $this->applyUnique($schema, $payload),
                'present' => $schema['x-laravel-present'] = true,
                'distinct' => $schema['x-laravel-distinct'] = true,
                'required_if', 'required_without', 'required_with', 'required_unless' => $schema['x-laravel-conditional-required'][] = [
                    'rule' => $name,
                    'payload' => $payload,
                ],
                default => null,
            };
        }

        $this->applyDatabaseRuleMetadata($schema, $rawRuleSet);

        $schema['type'] = $nullable ? [$type, 'null'] : $type;
        if ($format !== null) {
            $schema['format'] = $format;
        }
        if ($type === 'array') {
            if ($this->isJsonObjectField($field)) {
                $isJsonObject = true;
                $schema['type'] = $nullable ? ['object', 'null'] : 'object';
                $schema['additionalProperties'] = true;
            } else {
                $schema['items'] = ['type' => 'object', 'properties' => [], 'additionalProperties' => false];
            }
        }
        if ($type === 'object') {
            $schema['properties'] = [];
            $schema['additionalProperties'] = false;
        }
        $schema['x-laravel-rules'] = $rules;
        if (! $isBinary) {
            $schema['example'] = $isJsonObject ? (object) [] : $this->exampleFor($field, $type, $format);
        }

        return $schema;
    }

    private function isJsonObjectField(string $field): bool
    {
        $leaf = strtolower((string) str($field)->afterLast('.'));
        $leaf = preg_replace('/^(search_)?(from_|to_)?/', '', $leaf) ?: $leaf;

        return in_array($leaf, [
            'settings', 'metadata', 'configuration', 'criteria', 'parameters',
            'filter_definition', 'segment_definition', 'profile_snapshot',
        ], true);
    }

    /** @param array<string,mixed> $schema @return array<string,mixed> */
    private function mergeSchemaOverride(string $requestClass, array $schema): array
    {
        if (! method_exists($requestClass, 'openApiSchema')) {
            return $schema;
        }

        try {
            $override = $requestClass::openApiSchema();
        } catch (Throwable) {
            return $schema;
        }

        return is_array($override) ? $this->deepMerge($schema, $override) : $schema;
    }

    /** @param array<string,mixed> $base @param array<string,mixed> $override @return array<string,mixed> */
    private function deepMerge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && ! array_is_list($value) && isset($base[$key]) && is_array($base[$key]) && ! array_is_list($base[$key])) {
                $base[$key] = $this->deepMerge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    /** @param array<string,mixed> $schema @param array<string,mixed> $propertySchema */
    private function insertFieldSchema(array &$schema, string $field, array $propertySchema, bool $required): void
    {
        $segments = explode('.', $field);
        $this->insertIntoObject($schema, $segments, $propertySchema, $required);
    }

    /** @param array<string,mixed> $node @param list<string> $segments @param array<string,mixed> $propertySchema */
    private function insertIntoObject(array &$node, array $segments, array $propertySchema, bool $required): void
    {
        $segment = array_shift($segments);
        if ($segment === null || $segment === '') {
            return;
        }

        if ($segment === '*') {
            $node['type'] = 'array';
            $node['items'] ??= ['type' => 'object', 'properties' => [], 'additionalProperties' => false];

            if ($segments === []) {
                $node['items'] = $propertySchema;

                return;
            }

            if (($node['items']['type'] ?? null) !== 'object') {
                $node['items'] = ['type' => 'object', 'properties' => [], 'additionalProperties' => false];
            }

            $this->insertIntoObject($node['items'], $segments, $propertySchema, $required);

            return;
        }

        if ($segments === []) {
            $node['properties'][$segment] = $propertySchema;
            if ($required) {
                $node['_required'][$segment] = true;
            }

            return;
        }

        $next = $segments[0] ?? null;
        if ($next === '*') {
            $node['properties'][$segment] ??= [
                'type' => 'array',
                'items' => ['type' => 'object', 'properties' => [], 'additionalProperties' => false],
            ];
        } else {
            $node['properties'][$segment] ??= [
                'type' => 'object',
                'properties' => [],
                'additionalProperties' => false,
            ];
        }

        $this->insertIntoObject($node['properties'][$segment], $segments, $propertySchema, $required);
    }

    /** @param array<string,mixed> $schema */
    private function finalizeObjectSchema(array &$schema): void
    {
        foreach (($schema['properties'] ?? []) as &$property) {
            if (is_array($property)) {
                $this->finalizeNode($property);
            }
        }
        unset($property);

        if (isset($schema['_required'])) {
            $schema['required'] = array_values(array_keys($schema['_required']));
            unset($schema['_required']);
        }
    }

    /** @param array<string,mixed> $node */
    private function finalizeNode(array &$node): void
    {
        if (($node['type'] ?? null) === 'object' || isset($node['properties'])) {
            $node['properties'] ??= [];
            $node['additionalProperties'] ??= false;
            foreach ($node['properties'] as &$property) {
                if (is_array($property)) {
                    $this->finalizeNode($property);
                }
            }
            unset($property);

            if (isset($node['_required'])) {
                $node['required'] = array_values(array_keys($node['_required']));
                unset($node['_required']);
            }
        }

        if (($node['type'] ?? null) === 'array' && isset($node['items']) && is_array($node['items'])) {
            $this->finalizeNode($node['items']);
        }
    }

    /** @param list<string> $rules */
    private function isProhibited(array $rules): bool
    {
        foreach ($rules as $rule) {
            $name = strtolower(strtok($rule, ':') ?: $rule);
            if (str_starts_with($name, 'prohibited')) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string,mixed> $schema */
    private function applyMin(array &$schema, string $type, ?string $payload): void
    {
        if ($payload === null || ! is_numeric($payload)) {
            return;
        }

        if ($type === 'array') {
            $schema['minItems'] = (int) $payload;

            return;
        }

        $schema[$type === 'string' ? 'minLength' : 'minimum'] = (int) $payload;
    }

    /** @param array<string,mixed> $schema */
    private function applyMax(array &$schema, string $type, ?string $payload): void
    {
        if ($payload === null || ! is_numeric($payload)) {
            return;
        }

        if ($type === 'array') {
            $schema['maxItems'] = (int) $payload;

            return;
        }

        $schema[$type === 'string' ? 'maxLength' : 'maximum'] = (int) $payload;
    }

    /** @param array<string,mixed> $schema */
    private function applySize(array &$schema, string $type, ?string $payload): void
    {
        if ($payload === null || ! is_numeric($payload)) {
            return;
        }
        if ($type === 'string') {
            $schema['minLength'] = $schema['maxLength'] = (int) $payload;

            return;
        }
        if ($type === 'array') {
            $schema['minItems'] = $schema['maxItems'] = (int) $payload;
        }
    }

    private function applyDatabaseRuleMetadata(array &$schema, mixed $rawRuleSet): void
    {
        if (! is_array($rawRuleSet)) {
            return;
        }

        foreach ($rawRuleSet as $rule) {
            if ($rule instanceof Exists) {
                $this->applyExistsFromRuleObject($schema, $rule);

                continue;
            }

            if ($rule instanceof Unique) {
                $this->applyUniqueFromRuleObject($schema, $rule);
            }
        }
    }

    private function applyExistsFromRuleObject(array &$schema, Exists $rule): void
    {
        $ref = new ReflectionClass($rule);
        foreach (['table', 'column'] as $propertyName) {
            if (! $ref->hasProperty($propertyName)) {
                return;
            }
        }

        $table = $this->readRuleProperty($ref, $rule, 'table');
        $column = $this->readRuleProperty($ref, $rule, 'column');

        if (! is_string($table) || $table === '' || ! is_string($column) || $column === '') {
            return;
        }

        $schema['x-laravel-exists'] = [
            'table' => $table,
            'column' => $column,
        ];
    }

    private function applyUniqueFromRuleObject(array &$schema, Unique $rule): void
    {
        $ref = new ReflectionClass($rule);
        foreach (['table', 'column'] as $propertyName) {
            if (! $ref->hasProperty($propertyName)) {
                return;
            }
        }

        $table = $this->readRuleProperty($ref, $rule, 'table');
        $column = $this->readRuleProperty($ref, $rule, 'column');

        if (! is_string($table) || $table === '' || ! is_string($column) || $column === '') {
            return;
        }

        $schema['x-laravel-unique'] = [
            'table' => $table,
            'column' => $column,
            'ignore' => null,
            'id_column' => null,
        ];
    }

    private function readRuleProperty(ReflectionClass $ref, object $rule, string $propertyName): mixed
    {
        $property = $ref->getProperty($propertyName);
        $property->setAccessible(true);

        return $property->getValue($rule);
    }

    /** @param array<string,mixed> $schema */
    private function applyEnum(array &$schema, ?string $payload): void
    {
        if ($payload === null || $payload === '') {
            return;
        }
        $schema['enum'] = array_values(array_map(
            static fn (string $value): string => trim($value, " \t\n\r\0\x0B\"'"),
            str_getcsv($payload, ',', '"', '\\')
        ));
    }

    /** @param array<string,mixed> $schema */
    private function applyExists(array &$schema, ?string $payload): void
    {
        if ($payload === null || $payload === '') {
            return;
        }

        $parts = str_getcsv($payload, ',', '"', '\\');
        $schema['x-laravel-exists'] = [
            'table' => $parts[0] ?? null,
            'column' => $parts[1] ?? null,
        ];
    }

    /** @param array<string,mixed> $schema */
    private function applyUnique(array &$schema, ?string $payload): void
    {
        if ($payload === null || $payload === '') {
            return;
        }

        $parts = str_getcsv($payload, ',', '"', '\\');
        $schema['x-laravel-unique'] = [
            'table' => $parts[0] ?? null,
            'column' => $parts[1] ?? null,
            'ignore' => $parts[2] ?? null,
            'id_column' => $parts[3] ?? null,
        ];
    }

    private function isSensitive(string $field): bool
    {
        $field = strtolower($field);
        if (in_array($field, ['password', 'password_confirmation', 'current_password', 'new_password'], true)) {
            return false;
        }

        $sensitiveFields = array_map(
            static fn (mixed $value): string => strtolower((string) $value),
            (array) config('openapi-generator.sensitive_fields', [])
        );

        if (in_array($field, $sensitiveFields, true)) {
            return true;
        }

        foreach (['_hash', '_token', '_secret', '_private_key'] as $suffix) {
            if (str_ends_with($field, $suffix)) {
                return true;
            }
        }

        return false;
    }

    private function exampleFor(string $field, string $type, ?string $format): mixed
    {
        if ($format === 'email') {
            return 'user@kampus.ac.id';
        }
        if ($format === 'uuid') {
            return '00000000-0000-0000-0000-000000000000';
        }
        if ($format === 'date') {
            return '2026-05-12';
        }
        if ($format === 'date-time') {
            return '2026-05-12T10:00:00+07:00';
        }
        if ($type === 'integer') {
            return 1;
        }
        if ($type === 'number') {
            return 1.0;
        }
        if ($type === 'boolean') {
            return true;
        }
        if ($type === 'array') {
            return [];
        }
        if ($type === 'object') {
            return (object) [];
        }
        $leaf = basename(str_replace('.', '/', $field));

        return str_contains($field, 'password') ? '********' : $leaf.'_value';
    }
}
