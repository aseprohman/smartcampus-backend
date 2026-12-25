<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

use Superapps\OpenApiGenerator\Support\BuildResult;

final class OpenApiDocumentBuilder
{
    public function __construct(
        private readonly RouteScanner $routes,
        private readonly EndpointAnalyzer $analyzer,
        private readonly OpenApiDocumentMerger $merger,
    ) {}

    /** @param array<string,mixed> $options */
    public function build(string $module, array $options = []): BuildResult
    {
        $warnings = [];
        $errors = [];
        $endpoints = [];
        $tagMap = [];

        $document = [
            'openapi' => '3.1.0',
            'info' => [
                'title' => config('openapi-generator.title', 'Superapps Kampus API') . ' - ' . $module,
                'version' => config('openapi-generator.version', '1.0.0'),
                'description' => config('openapi-generator.description'),
            ],
            'servers' => config('openapi-generator.servers', []),
            'tags' => [],
            'paths' => [],
            'components' => [
                'schemas' => [],
                'securitySchemes' => $this->securitySchemes(),
                'responses' => $this->commonResponses(),
            ],
        ];

        $routes = $this->routes->forModule($module);

        foreach ($routes as $route) {
            $descriptor = $this->analyzer->analyze($module, $route, $options);
            $warnings = array_merge($warnings, $descriptor->warnings);
            $errors = array_merge($errors, $descriptor->errors);
            $endpoints[] = $descriptor->toArray();

            $path = $descriptor->openApiPath;
            $method = strtolower($descriptor->method);

            $document['paths'][$path] ??= [];
            $document['paths'][$path][$method] = $descriptor->operation;

            foreach ($descriptor->operation['tags'] ?? [$module] as $tag) {
                $tagMap[(string) $tag] = [
                    'name' => (string) $tag,
                    'description' => $this->tagDescription($module, (string) $tag),
                ];
            }

            foreach ($descriptor->schemas as $name => $schema) {
                $document['components']['schemas'][$name] = $schema;
            }
        }

        ksort($document['paths']);
        ksort($document['components']['schemas']);
        ksort($tagMap);
        $document['tags'] = array_values($tagMap);

        return new BuildResult($document, $endpoints, $warnings, $errors);
    }

    /** @param list<string> $modules @param array<string,mixed> $options */
    public function buildMerged(array $modules, array $options = []): BuildResult
    {
        $results = [];
        $warnings = [];
        $errors = [];
        $endpoints = [];

        foreach ($modules as $module) {
            $result = $this->build($module, $options);
            $results[] = [
                'module' => $module,
                'document' => $result->document,
            ];
            $warnings = array_merge($warnings, $result->warnings);
            $errors = array_merge($errors, $result->errors);
            $endpoints = array_merge($endpoints, $result->endpoints);
        }

        return new BuildResult(
            $this->merger->merge($results),
            $endpoints,
            $warnings,
            $errors,
        );
    }

    /** @return array<string,mixed> */
    private function commonResponses(): array
    {
        return [
            'Unauthenticated' => [
                'description' => 'Unauthenticated.',
                'content' => [
                    'application/json' => [
                        'schema' => $this->errorSchema('Unauthenticated.', 'UNAUTHENTICATED'),
                    ],
                ],
            ],
            'Forbidden' => [
                'description' => 'Forbidden.',
                'content' => [
                    'application/json' => [
                        'schema' => $this->errorSchema('You do not have permission.', 'PERMISSION_DENIED'),
                    ],
                ],
            ],
            'ValidationError' => [
                'description' => 'Validation failed.',
                'content' => [
                    'application/json' => [
                        'schema' => $this->errorSchema('Validation failed.', 'VALIDATION_ERROR'),
                    ],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function errorSchema(string $message, string $code): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'success' => ['type' => 'boolean', 'example' => false],
                'message' => ['type' => 'string', 'example' => $message],
                'code' => ['type' => ['string', 'null'], 'example' => $code],
                'errors' => ['type' => ['object', 'array']],
                'meta' => [
                    'type' => 'object',
                    'properties' => [
                        'correlation_id' => ['type' => 'string'],
                    ],
                    'additionalProperties' => true,
                ],
            ],
            'required' => ['success', 'message', 'errors', 'meta'],
        ];
    }

    private function tagDescription(string $module, string $tag): string
    {
        return $tag === $module ? "{$module} module endpoints" : "{$module} - {$tag} endpoints";
    }

    /** @return array<string,mixed> */
    private function securitySchemes(): array
    {
        $schemes = [];

        if ((bool) config('openapi-generator.security.bearer', true)) {
            $schemes['bearerAuth'] = [
                'type' => 'http',
                'scheme' => 'bearer',
                'bearerFormat' => 'JWT/OAuth2 access token',
            ];
        }

        if ((bool) config('openapi-generator.security.oauth2', true)) {
            $schemes['oauth2'] = [
                'type' => 'oauth2',
                'flows' => [
                    'authorizationCode' => [
                        'authorizationUrl' => config('openapi-generator.security.oauth2_authorization_url', '/api/iam/oauth/authorize'),
                        'tokenUrl' => config('openapi-generator.security.oauth2_token_url', '/api/iam/oauth/token'),
                        'scopes' => new \stdClass(),
                    ],
                    'password' => [
                        'tokenUrl' => config('openapi-generator.security.oauth2_token_url', '/api/iam/oauth/token'),
                        'scopes' => new \stdClass(),
                    ],
                ],
            ];
        }

        return $schemes;
    }
}
