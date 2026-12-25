<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Services;

final class OpenApiDocumentMerger
{
    /**
     * @param list<array{module:string,document:array<string,mixed>}> $moduleDocuments
     * @return array<string,mixed>
     */
    public function merge(array $moduleDocuments): array
    {
        $document = [
            'openapi' => '3.1.0',
            'info' => [
                'title' => config('openapi-generator.title', 'Superapps Kampus API') . ' - Smartkampus',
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

        $tagMap = [];

        foreach ($moduleDocuments as $item) {
            $module = $this->normalizeModuleName($item['module']);
            $mergedModuleDocument = $this->namespaceDocument((array) $item['document'], $module);

            foreach (($mergedModuleDocument['paths'] ?? []) as $path => $methods) {
                foreach ($methods as $method => $operation) {
                    if (! is_array($operation)) {
                        continue;
                    }

                    $document['paths'][$path] ??= [];
                    $document['paths'][$path][$method] = $operation;

                    foreach (($operation['tags'] ?? []) as $tag) {
                        if (! is_string($tag) || $tag === '') {
                            continue;
                        }

                        $tagMap[$tag] = [
                            'name' => $tag,
                            'description' => $this->tagDescription($module, $tag),
                        ];
                    }
                }
            }

            foreach (($mergedModuleDocument['components']['schemas'] ?? []) as $name => $schema) {
                $document['components']['schemas'][$name] = $schema;
            }
        }

        ksort($document['paths']);
        ksort($document['components']['schemas']);
        ksort($tagMap);
        $document['tags'] = array_values($tagMap);

        return $document;
    }

    /**
     * @param array<string,mixed> $document
     * @return array<string,mixed>
     */
    private function namespaceDocument(array $document, string $module): array
    {
        $schemaMap = [];
        $originalSchemas = (array) ($document['components']['schemas'] ?? []);

        foreach (array_keys($originalSchemas) as $schemaName) {
            $schemaMap[$schemaName] = $module . '_' . $schemaName;
        }

        if ($schemaMap !== []) {
            $document['components']['schemas'] = [];
            foreach ($originalSchemas as $schemaName => $schema) {
                $document['components']['schemas'][$schemaMap[$schemaName]] = $schema;
            }
        }

        $this->rewriteSchemaRefs($document, $schemaMap);
        $this->prefixOperationTags($document, $module);

        return $document;
    }

    /**
     * @param array<string,mixed> $node
     * @param array<string,string> $schemaMap
     */
    private function rewriteSchemaRefs(array &$node, array $schemaMap): void
    {
        foreach ($node as $key => &$value) {
            if (is_string($value)) {
                $value = $this->rewriteSchemaRef($value, $schemaMap);
                continue;
            }

            if (is_array($value)) {
                $this->rewriteSchemaRefs($value, $schemaMap);
            }
        }
        unset($value);
    }

    /**
     * @param array<string,string> $schemaMap
     */
    private function rewriteSchemaRef(string $value, array $schemaMap): string
    {
        if (! preg_match('~^#/components/schemas/([^/]+)$~', $value, $matches)) {
            return $value;
        }

        $schemaName = $matches[1];
        if (! isset($schemaMap[$schemaName])) {
            return $value;
        }

        return '#/components/schemas/' . $schemaMap[$schemaName];
    }

    /**
     * @param array<string,mixed> $document
     */
    private function prefixOperationTags(array &$document, string $module): void
    {
        if (! isset($document['paths']) || ! is_array($document['paths'])) {
            return;
        }

        $paths = &$document['paths'];

        foreach ($paths as &$methods) {
            if (! is_array($methods)) {
                continue;
            }

            foreach ($methods as &$operation) {
                if (! is_array($operation) || ! isset($operation['tags']) || ! is_array($operation['tags'])) {
                    continue;
                }

                $operation['tags'] = array_values(array_map(
                    fn (mixed $tag): string => $this->mergedTagName($module, (string) $tag),
                    $operation['tags']
                ));
            }
            unset($operation);
        }
        unset($methods);
    }

    private function mergedTagName(string $module, string $tag): string
    {
        if ($tag === '' || $tag === $module) {
            return $module;
        }

        return $module . ' / ' . $tag;
    }

    private function tagDescription(string $module, string $tag): string
    {
        return $tag === $module ? "{$module} module endpoints" : "{$module} - {$tag} endpoints";
    }

    private function normalizeModuleName(string $module): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '', trim($module))) ?: trim($module);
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
