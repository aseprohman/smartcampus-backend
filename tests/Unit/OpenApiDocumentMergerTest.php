<?php

namespace Tests\Unit;

use Superapps\OpenApiGenerator\Services\OpenApiDocumentMerger;
use Tests\TestCase;

final class OpenApiDocumentMergerTest extends TestCase
{
    public function test_it_merges_module_documents_with_namespaced_schemas_and_tags(): void
    {
        $merger = app(OpenApiDocumentMerger::class);

        $document = $merger->merge([
            [
                'module' => 'IAM',
                'document' => [
                    'paths' => [
                        '/api/iam/users' => [
                            'get' => [
                                'tags' => ['Users'],
                                'responses' => [
                                    '200' => [
                                        'content' => [
                                            'application/json' => [
                                                'schema' => ['$ref' => '#/components/schemas/UserResource'],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'components' => [
                        'schemas' => [
                            'UserResource' => [
                                'type' => 'object',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'module' => 'Master',
                'document' => [
                    'paths' => [
                        '/api/master/users' => [
                            'get' => [
                                'tags' => ['Users'],
                                'responses' => [
                                    '200' => [
                                        'content' => [
                                            'application/json' => [
                                                'schema' => ['$ref' => '#/components/schemas/UserResource'],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'components' => [
                        'schemas' => [
                            'UserResource' => [
                                'type' => 'object',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        self::assertSame('Superapps Kampus API - Smartkampus', $document['info']['title']);
        self::assertArrayHasKey('IAM_UserResource', $document['components']['schemas']);
        self::assertArrayHasKey('Master_UserResource', $document['components']['schemas']);
        self::assertSame('#/components/schemas/IAM_UserResource', $document['paths']['/api/iam/users']['get']['responses']['200']['content']['application/json']['schema']['$ref']);
        self::assertSame('#/components/schemas/Master_UserResource', $document['paths']['/api/master/users']['get']['responses']['200']['content']['application/json']['schema']['$ref']);
        self::assertSame(['IAM / Users'], $document['paths']['/api/iam/users']['get']['tags']);
        self::assertSame(['Master / Users'], $document['paths']['/api/master/users']['get']['tags']);
    }
}
