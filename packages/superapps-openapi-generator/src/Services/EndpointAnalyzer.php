<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use Superapps\OpenApiGenerator\Support\EndpointDescriptor;

final class EndpointAnalyzer
{
    public function __construct(
        private readonly FormRequestSchemaExtractor $requestExtractor,
        private readonly ResourceSchemaExtractor $resourceExtractor,
        private readonly PermissionExtractor $permissionExtractor,
    ) {}

    /** @param array<string,mixed> $options */
    public function analyze(string $module, Route $route, array $options = []): EndpointDescriptor
    {
        $warnings = [];
        $errors = [];

        [$controller, $action] = $this->controllerAction($route);
        $method = $this->primaryMethod($route);
        $uri = '/'.trim($route->uri(), '/');
        $path = $this->toOpenApiPath($uri);

        $operationId = $this->operationId($module, $method, $uri, $action);
        $permission = $this->permissionExtractor->fromRoute($route);
        $isPublic = $this->isPublic($route, $permission);

        $operation = [
            'tags' => [$this->groupTag($module, $controller)],
            'operationId' => $operationId,
            'summary' => str($action)->headline()->toString(),
            'description' => 'Generated from real Laravel route/controller signature.',
            'parameters' => $this->pathParameters($uri, $route),
            'responses' => [],
            'x-controller' => $controller,
            'x-action' => $action,
            'x-route-name' => $route->getName(),
            'x-permission' => $permission,
            'x-generated-from' => 'superapps-openapi-generator',
        ];

        if (! $isPublic) {
            $operation['security'] = [['bearerAuth' => []]];
        }

        $schemas = [];
        $requestClass = null;
        $resourceClass = null;
        $responseStrategy = ['type' => 'generic', 'error_statuses' => []];

        if ($controller && class_exists($controller) && method_exists($controller, $action)) {
            $reflection = new ReflectionMethod($controller, $action);
            $requestClass = $this->detectFormRequest($reflection);
            $resourceUsage = $this->resourceExtractor->detectResourceUsageFromController($reflection);
            $resourceUsage = $this->routeResourceUsage($route) ?? $resourceUsage;
            $resourceClass = $resourceUsage['class'] ?? null;
            $responseStrategy = $this->detectResponseStrategy($reflection, $resourceUsage);
        } else {
            $warnings[] = "Controller method not found for {$method} {$uri}: {$controller}@{$action}";
        }

        if ($resourceClass) {
            $responseSchemaName = class_basename($resourceClass);
            $schemas[$responseSchemaName] = $this->resourceExtractor->schema($resourceClass);
        } elseif ((bool) ($options['fail_on_missing_resource'] ?? false) && $responseStrategy['type'] !== 'no_content') {
            $errors[] = "Missing Resource response detection for {$method} {$uri}";
        } elseif ($responseStrategy['type'] === 'generic') {
            $warnings[] = "No Resource detected for {$method} {$uri}; generated generic response.";
        }

        if ($requestClass) {
            $requestSchemaName = class_basename($requestClass);
            $requestSchema = $this->requestExtractor->schema($requestClass);
            if ($resourceClass) {
                $requestSchema = $this->inheritResourceEnums(
                    $requestSchema,
                    $schemas[class_basename($resourceClass)],
                );
            }
            $schemas[$requestSchemaName] = $requestSchema;
            if (in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
                $operation['parameters'] = [
                    ...$operation['parameters'],
                    ...$this->queryParameters($schemas[$requestSchemaName]),
                ];
            } elseif (strtoupper($method) !== 'DELETE' && ($schemas[$requestSchemaName]['properties'] ?? []) !== []) {
                $requestContentType = $this->requestContentType($schemas[$requestSchemaName]);
                $operation['requestBody'] = [
                    'required' => true,
                    'content' => [
                        $requestContentType => [
                            'schema' => ['$ref' => '#/components/schemas/'.$requestSchemaName],
                        ],
                    ],
                ];
            }
        } elseif ((bool) ($options['fail_on_missing_request'] ?? false) && ! in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
            $errors[] = "Missing FormRequest for mutating endpoint {$method} {$uri}";
        } elseif (! in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
            $warnings[] = "No FormRequest detected for {$method} {$uri}";
        }

        $operation['responses'] = $this->buildResponses($responseStrategy, $resourceClass);
        if ($controller && method_exists($controller, 'openApiResponses')) {
            $customResponses = $controller::openApiResponses($action);
            if (is_array($customResponses) && $customResponses !== []) {
                $operation['responses'] = $customResponses;
            }
        }
        $operation['responses']['401'] = ['$ref' => '#/components/responses/Unauthenticated'];
        $operation['responses']['403'] = ['$ref' => '#/components/responses/Forbidden'];
        $operation['responses']['422'] = ['$ref' => '#/components/responses/ValidationError'];

        return new EndpointDescriptor(
            method: $method,
            uri: $uri,
            openApiPath: $path,
            controller: $controller ?: 'Closure',
            action: $action ?: '__invoke',
            operation: $operation,
            schemas: $schemas,
            warnings: $warnings,
            errors: $errors,
        );
    }

    /** @return array{0:string,1:string} */
    private function controllerAction(Route $route): array
    {
        $uses = $route->getAction('uses');

        if (is_string($uses) && str_contains($uses, '@')) {
            [$controller, $action] = explode('@', $uses, 2);

            return [$controller, $action];
        }

        if (is_array($uses) && isset($uses[0], $uses[1])) {
            return [$uses[0], $uses[1]];
        }

        $actionName = $route->getActionName();
        if (is_string($actionName) && str_contains($actionName, '@')) {
            [$controller, $action] = explode('@', $actionName, 2);

            return [$controller, $action];
        }

        return ['', ''];
    }

    private function primaryMethod(Route $route): string
    {
        foreach ($route->methods() as $method) {
            if (! in_array($method, ['HEAD', 'OPTIONS'], true)) {
                return strtoupper($method);
            }
        }

        return 'GET';
    }

    private function toOpenApiPath(string $uri): string
    {
        return preg_replace('/\{([^}:]+)(\?)?\}/', '{$1}', $uri) ?: $uri;
    }

    /** @return list<array<string,mixed>> */
    private function pathParameters(string $uri, Route $route): array
    {
        preg_match_all('/\{([^}:]+)(\?)?\}/', $uri, $matches);
        $parameters = [];

        foreach ($matches[1] ?? [] as $name) {
            $constraint = (string) ($route->wheres[$name] ?? '');
            $isUuid = str_contains($constraint, '{8}')
                && str_contains($constraint, '{12}')
                && substr_count($constraint, '-') >= 4;
            $schema = $isUuid
                ? ['type' => 'string', 'format' => 'uuid']
                : ((str_contains($constraint, '[0-9]') || str_contains($constraint, '\\d'))
                    ? ['type' => 'integer']
                    : ['type' => 'string']);
            $parameters[] = [
                'name' => $name,
                'in' => 'path',
                'required' => true,
                'schema' => $schema,
            ];
        }

        return $parameters;
    }

    private function operationId(string $module, string $method, string $uri, string $action): string
    {
        $base = $module.'_'.strtolower($method).'_'.trim(str_replace(['/', '{', '}', '-'], '_', $uri), '_').'_'.$action;

        return preg_replace('/_+/', '_', $base) ?: uniqid('operation_', false);
    }

    private function detectFormRequest(ReflectionMethod $method): ?string
    {
        foreach ($method->getParameters() as $parameter) {
            foreach ($this->extractClassNames($parameter->getType()) as $class) {
                if (is_subclass_of($class, FormRequest::class)) {
                    return $class;
                }
            }
        }

        return null;
    }

    /** @return array{class:string,collection:bool}|null */
    private function routeResourceUsage(Route $route): ?array
    {
        $resourceClass = $route->defaults['openapi_resource'] ?? null;
        if (! is_string($resourceClass) || ! class_exists($resourceClass)) {
            return null;
        }

        return [
            'class' => $resourceClass,
            'collection' => (bool) ($route->defaults['openapi_collection'] ?? false),
        ];
    }

    /** @return list<string> */
    private function extractClassNames(?ReflectionType $type): array
    {
        if (! $type) {
            return [];
        }

        if ($type instanceof ReflectionNamedType) {
            return $type->isBuiltin() ? [] : [$type->getName()];
        }

        if ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
            $classNames = [];

            foreach ($type->getTypes() as $innerType) {
                foreach ($this->extractClassNames($innerType) as $className) {
                    $classNames[] = $className;
                }
            }

            return array_values(array_unique($classNames));
        }

        return [];
    }

    private function isPublic(Route $route, ?string $permission): bool
    {
        $middleware = collect($route->gatherMiddleware())->map(static fn ($m) => is_string($m) ? $m : '')->all();
        $hasAuth = collect($middleware)->contains(static fn (string $m): bool => str_starts_with($m, 'auth'));

        return ! $hasAuth && $permission === null;
    }

    private function groupTag(string $module, string $controller): string
    {
        if ($controller === '' || ! str_contains($controller, '\\Controllers\\')) {
            return $module;
        }

        [, $tail] = explode('\\Controllers\\', $controller, 2);
        $parts = explode('\\', $tail);
        array_pop($parts);

        return $parts === [] ? $module : implode(' / ', $parts);
    }

    /** @param array{class:string,collection:bool}|null $resourceUsage @return array<string,mixed> */
    private function detectResponseStrategy(ReflectionMethod $method, ?array $resourceUsage): array
    {
        $source = $this->methodSource($method);
        preg_match_all('/(?:->error|ApiResponse::error)\([^\)]*,\s*(\d{3})/m', $source, $errorMatches);
        $errorStatuses = array_values(array_unique(array_map('intval', $errorMatches[1] ?? [])));

        if (preg_match('/(?:->noContent|ApiResponse::noContent)\s*\(/', $source)) {
            return ['type' => 'no_content', 'error_statuses' => $errorStatuses];
        }

        if (preg_match('/(?:->paginated|ApiResponse::paginated)\s*\(/', $source)) {
            return ['type' => 'paginated', 'resource' => $resourceUsage['class'] ?? null, 'error_statuses' => $errorStatuses];
        }

        if (preg_match('/(?:->created|ApiResponse::created)\s*\(/', $source)) {
            return ['type' => 'created', 'resource' => $resourceUsage['class'] ?? null, 'error_statuses' => $errorStatuses];
        }

        if (preg_match('/(?:->success|ApiResponse::success)\s*\(/', $source)) {
            return ['type' => 'success', 'resource' => $resourceUsage['class'] ?? null, 'error_statuses' => $errorStatuses];
        }

        if (($resourceUsage['class'] ?? null) !== null) {
            return [
                'type' => ($resourceUsage['collection'] ?? false) ? 'collection' : 'resource',
                'resource' => $resourceUsage['class'],
                'error_statuses' => $errorStatuses,
            ];
        }

        return ['type' => 'generic', 'error_statuses' => $errorStatuses];
    }

    private function methodSource(ReflectionMethod $method): string
    {
        $file = $method->getFileName();
        if (! $file || ! is_file($file)) {
            return '';
        }

        $source = file_get_contents($file) ?: '';
        $lines = explode("\n", $source);

        return implode("\n", array_slice($lines, max(0, $method->getStartLine() - 1), max(0, $method->getEndLine() - $method->getStartLine() + 1)));
    }

    /** @return array<string,mixed> */
    private function buildResponses(array $strategy, ?string $resourceClass): array
    {
        $responses = [];
        $resourceRef = $resourceClass ? ['$ref' => '#/components/schemas/'.class_basename($resourceClass)] : ['type' => 'object'];

        switch ($strategy['type']) {
            case 'no_content':
                $responses['204'] = ['description' => 'No Content'];
                break;

            case 'paginated':
                $responses['200'] = $this->responseWithSchema('OK', $this->paginatedEnvelopeSchema($resourceRef));
                break;

            case 'created':
                $responses['201'] = $this->responseWithSchema('Created', $this->successEnvelopeSchema($resourceRef, true));
                break;

            case 'success':
                $responses['200'] = $this->responseWithSchema('OK', $this->successEnvelopeSchema($resourceRef));
                break;

            case 'collection':
                $responses['200'] = $this->responseWithSchema('OK', [
                    'type' => 'array',
                    'items' => $resourceRef,
                ]);
                break;

            case 'resource':
                $responses['200'] = $this->responseWithSchema('OK', $resourceRef);
                break;

            default:
                $responses['200'] = $this->responseWithSchema('OK', $this->genericSuccessResponseSchema());
                break;
        }

        foreach (($strategy['error_statuses'] ?? []) as $status) {
            $responses[(string) $status] = $this->responseWithSchema('Error', $this->errorEnvelopeSchema());
        }

        return $responses;
    }

    /** @param array<string,mixed> $schema @return array<string,mixed> */
    private function responseWithSchema(string $description, array $schema): array
    {
        return [
            'description' => $description,
            'content' => [
                'application/json' => [
                    'schema' => $schema,
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $dataSchema @return array<string,mixed> */
    private function successEnvelopeSchema(array $dataSchema, bool $created = false): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'success' => ['type' => 'boolean', 'example' => true],
                'message' => ['type' => 'string', 'example' => $created ? 'Resource created successfully.' : 'OK'],
                'data' => $dataSchema,
                'meta' => $this->metaSchema(),
            ],
            'required' => ['success', 'message', 'data', 'meta'],
        ];
    }

    /** @param array<string,mixed> $itemSchema @return array<string,mixed> */
    private function paginatedEnvelopeSchema(array $itemSchema): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'success' => ['type' => 'boolean', 'example' => true],
                'message' => ['type' => 'string', 'example' => 'OK'],
                'data' => [
                    'type' => 'array',
                    'items' => $itemSchema,
                ],
                'meta' => [
                    'type' => 'object',
                    'properties' => [
                        'pagination' => [
                            'type' => 'object',
                            'properties' => [
                                'current_page' => ['type' => ['integer', 'null']],
                                'per_page' => ['type' => 'integer'],
                                'total' => ['type' => 'integer'],
                                'last_page' => ['type' => 'integer'],
                                'from' => ['type' => ['integer', 'null']],
                                'to' => ['type' => ['integer', 'null']],
                                'has_more_pages' => ['type' => 'boolean'],
                            ],
                            'required' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to', 'has_more_pages'],
                        ],
                        'correlation_id' => ['type' => 'string'],
                    ],
                    'required' => ['pagination'],
                ],
            ],
            'required' => ['success', 'message', 'data', 'meta'],
        ];
    }

    /** @return array<string,mixed> */
    private function errorEnvelopeSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'success' => ['type' => 'boolean', 'example' => false],
                'message' => ['type' => 'string'],
                'code' => ['type' => ['string', 'null']],
                'errors' => ['type' => ['object', 'array']],
                'meta' => $this->metaSchema(),
            ],
            'required' => ['success', 'message', 'errors', 'meta'],
        ];
    }

    /** @return array<string,mixed> */
    private function metaSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'correlation_id' => ['type' => 'string'],
            ],
            'additionalProperties' => true,
        ];
    }

    /** @return array<string,mixed> */
    private function genericSuccessResponseSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'success' => ['type' => 'boolean'],
                'message' => ['type' => 'string'],
                'data' => ['type' => 'object'],
                'meta' => $this->metaSchema(),
            ],
            'required' => ['success', 'message', 'data', 'meta'],
        ];
    }

    /** @param array<string,mixed> $schema */
    private function requestContentType(array $schema): string
    {
        return $this->schemaContainsBinary($schema)
            ? 'multipart/form-data'
            : 'application/json';
    }

    /** @param array<string,mixed> $schema */
    private function schemaContainsBinary(array $schema): bool
    {
        if (($schema['format'] ?? null) === 'binary') {
            return true;
        }

        foreach (['properties', 'items'] as $key) {
            $value = $schema[$key] ?? null;

            if (! is_array($value)) {
                continue;
            }

            if ($key === 'items' && $this->schemaContainsBinary($value)) {
                return true;
            }

            if ($key === 'properties') {
                foreach ($value as $propertySchema) {
                    if (is_array($propertySchema) && $this->schemaContainsBinary($propertySchema)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /** @param array<string,mixed> $schema @return list<array<string,mixed>> */
    private function queryParameters(array $schema): array
    {
        $required = array_flip((array) ($schema['required'] ?? []));
        $parameters = [];

        foreach ((array) ($schema['properties'] ?? []) as $name => $propertySchema) {
            if (! is_array($propertySchema) || ($propertySchema['format'] ?? null) === 'binary') {
                continue;
            }

            $parameter = [
                'name' => (string) $name,
                'in' => 'query',
                'required' => isset($required[$name]),
                'schema' => $propertySchema,
            ];

            $types = (array) ($propertySchema['type'] ?? []);
            if (in_array('object', $types, true)) {
                $parameter['style'] = 'deepObject';
                $parameter['explode'] = true;
            } elseif (in_array('array', $types, true)) {
                $parameter['style'] = 'form';
                $parameter['explode'] = true;
            }

            $parameters[] = $parameter;
        }

        return $parameters;
    }

    /** @param array<string,mixed> $requestSchema @param array<string,mixed> $resourceSchema @return array<string,mixed> */
    private function inheritResourceEnums(array $requestSchema, array $resourceSchema): array
    {
        foreach ((array) ($requestSchema['properties'] ?? []) as $name => $propertySchema) {
            $resourceProperty = $resourceSchema['properties'][$name] ?? null;
            if (! is_array($propertySchema) || ! is_array($resourceProperty)) {
                continue;
            }

            if (($propertySchema['enum'] ?? []) === [] && ($resourceProperty['enum'] ?? []) !== []) {
                $propertySchema['enum'] = array_values((array) $resourceProperty['enum']);
            }

            if (($propertySchema['properties'] ?? []) !== [] && ($resourceProperty['properties'] ?? []) !== []) {
                $propertySchema = $this->inheritResourceEnums($propertySchema, $resourceProperty);
            }

            $requestSchema['properties'][$name] = $propertySchema;
        }

        return $requestSchema;
    }
}
