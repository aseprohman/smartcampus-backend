<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class IamMongoLogServiceSchemaTest extends TestCase
{
    private SchemaFakeMongoDatabase $database;

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'audit' => [
                'detail_connection' => 'mongodb',
                'collections' => [
                    'audit_events' => 'audit_events',
                    'security_events' => 'security_events',
                    'activity_logs' => 'activity_logs',
                    'api_request_logs' => 'api_request_logs',
                    'integration_events' => 'integration_events',
                    'job_events' => 'job_events',
                ],
                'masking' => [
                    'password',
                    'token',
                    'provider_code',
                    'authorization_code',
                ],
            ],
        ]));

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $this->database = new SchemaFakeMongoDatabase;
        DB::swap(new SchemaFakeMongoDatabaseManager($this->database));
    }

    public function test_upsert_document_redacts_sensitive_values_recursively(): void
    {
        $service = new IamMongoLogService;

        $service->writeIntegrationEvent([
            'event_id' => 'integration-1',
            'correlation_id' => 'corr-1',
            'metadata' => [
                'password' => 'secret',
                'request' => [
                    'headers' => [
                        'authorization' => 'Bearer plain',
                    ],
                    'body' => [
                        'provider_code' => 'raw-provider-code',
                    ],
                ],
            ],
        ]);

        $document = $this->database->collection('integration_events')->findOne(['event_id' => 'integration-1']);

        self::assertSame('[redacted]', $document['metadata']['password']);
        self::assertSame('[redacted]', $document['metadata']['request']['headers']['authorization']);
        self::assertSame('[redacted]', $document['metadata']['request']['body']['provider_code']);
    }

    public function test_upsert_document_requires_correlation_id(): void
    {
        $service = new IamMongoLogService;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('correlation_id is required');

        $service->upsertDocument('activity_logs', [
            'event_id' => 'activity-1',
        ], 'activity');
    }

    public function test_activity_payload_is_enriched_with_actor_entity_and_source_nodes(): void
    {
        $service = new IamMongoLogService;

        $service->writeActivityLog([
            'event_id' => 'activity-1',
            'correlation_id' => 'corr-activity-1',
            'actor_id' => 'user-1',
            'entity_id' => 'role-1',
            'entity_type' => 'role',
            'ip_address' => '10.10.10.10',
            'user_agent' => 'PHPUnit',
            'metadata' => [
                'actor_display_name' => 'Test User',
            ],
        ]);

        $document = $this->database->collection('activity_logs')->findOne(['event_id' => 'activity-1']);

        self::assertSame('user-1', $document['actor']['id']);
        self::assertSame('user', $document['actor']['type']);
        self::assertSame('Test User', $document['actor']['display_name']);
        self::assertSame('role-1', $document['entity']['id']);
        self::assertSame('role', $document['entity']['type']);
        self::assertSame('10.10.10.10', $document['source']['ip_address']);
        self::assertSame('PHPUnit', $document['source']['user_agent']);
    }

    public function test_api_request_payload_is_stored_in_compact_schema(): void
    {
        $service = new IamMongoLogService;

        $service->writeApiRequestLog([
            'correlation_id' => 'corr-request-1',
            'ts' => '2026-05-29T00:30:11.103Z',
            'route_name' => 'iam.user.index',
            'path' => '/api/iam/users',
            'method' => 'GET',
            'actor_id' => 'user-2',
            'actor_type' => 'user',
            'ip' => '10.10.10.10',
            'user_agent' => 'PHPUnit',
            'status' => 'success',
            'status_code' => 200,
            'duration_ms' => 28,
            'request_size' => '221 B',
            'response_size' => '1.5 MB',
        ]);

        $document = $this->database->collection('api_request_logs')->findOne(['_id' => 'corr-request-1']);

        self::assertSame('corr-request-1', $document['_id']);
        self::assertSame('corr-request-1', $document['correlation_id']);
        self::assertSame('iam.user.index', $document['route_name']);
        self::assertSame('/api/iam/users', $document['path']);
        self::assertSame('GET', $document['method']);
        self::assertSame('success', $document['status']);
        self::assertSame(200, $document['status_code']);
        self::assertSame(28, $document['duration_ms']);
        self::assertSame('221 B', $document['request_size']);
        self::assertSame('1.5 MB', $document['response_size']);
        self::assertSame('user-2', $document['actor_id']);
        self::assertSame('user', $document['actor_type']);
        self::assertSame('10.10.10.10', $document['ip']);
        self::assertSame('PHPUnit', $document['user_agent']);
        self::assertArrayNotHasKey('event_id', $document);
        self::assertArrayNotHasKey('metadata', $document);
        self::assertArrayNotHasKey('request', $document);
        self::assertArrayNotHasKey('response', $document);
        self::assertArrayNotHasKey('source', $document);
    }

    public function test_initialize_collections_includes_new_compound_indexes(): void
    {
        $service = new IamMongoLogService;

        $report = $service->initializeCollections();
        $auditIndexes = array_column($report[0]['indexes'], 'status', 'name');

        self::assertArrayHasKey('audit_events_correlation_id_created_at_index', $auditIndexes);
        self::assertArrayHasKey('audit_events_event_type_status_created_at_index', $auditIndexes);
        self::assertArrayHasKey('audit_events_action_created_at_index', $auditIndexes);
        self::assertSame('ensured', $auditIndexes['audit_events_correlation_id_created_at_index']);
    }
}

final class SchemaFakeMongoDatabaseManager
{
    public function __construct(
        private readonly SchemaFakeMongoDatabase $database,
    ) {}

    public function connection(?string $name = null): object
    {
        return new class($this->database)
        {
            public function __construct(
                private readonly SchemaFakeMongoDatabase $database,
            ) {}

            public function getDatabase(): SchemaFakeMongoDatabase
            {
                return $this->database;
            }
        };
    }
}

final class SchemaFakeMongoDatabase
{
    /**
     * @var array<string, SchemaFakeMongoCollection>
     */
    private array $collections = [];

    /**
     * @var array<string, SchemaFakeMongoCollection>
     */
    private array $selectedCollections = [];

    public function selectCollection(string $name): SchemaFakeMongoCollection
    {
        return $this->collections[$name]
            ?? $this->selectedCollections[$name]
            ??= new SchemaFakeMongoCollection($name);
    }

    public function createCollection(string $name): void
    {
        $this->collections[$name] = $this->selectCollection($name);
    }

    /**
     * @return array<int, object>
     */
    public function listCollections(): array
    {
        return array_map(
            static fn (string $name): object => new class($name)
            {
                public function __construct(
                    private readonly string $name,
                ) {}

                public function getName(): string
                {
                    return $this->name;
                }
            },
            array_keys($this->collections)
        );
    }

    public function collection(string $name): SchemaFakeMongoCollection
    {
        return $this->collections[$name] ?? $this->selectedCollections[$name];
    }
}

final class SchemaFakeMongoCollection
{
    /**
     * @var array<int, object>
     */
    private array $indexes = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $documents = [];

    public function __construct(
        private readonly string $name,
    ) {
        $this->indexes[] = new SchemaFakeMongoIndex('_id_', ['_id' => 1]);
    }

    /**
     * @return array<int, object>
     */
    public function listIndexes(): array
    {
        return $this->indexes;
    }

    public function createIndex(array $key, array $options = []): void
    {
        $this->indexes[] = new SchemaFakeMongoIndex(
            (string) ($options['name'] ?? $this->name.'_index_'.count($this->indexes)),
            $key
        );
    }

    public function updateOne(array $filter, array $update, array $options = []): void
    {
        $documentId = (string) ($filter['_id'] ?? $filter['event_id'] ?? '');
        $document = $update['$setOnInsert'] ?? $update['$set'] ?? [];

        if ($documentId !== '' && ! isset($this->documents[$documentId])) {
            $this->documents[$documentId] = $document;
        }
    }

    public function findOne(array $filter): ?array
    {
        $documentId = (string) ($filter['_id'] ?? $filter['event_id'] ?? '');

        return $this->documents[$documentId] ?? null;
    }
}

final class SchemaFakeMongoIndex
{
    public function __construct(
        private readonly string $name,
        private readonly array $key,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getKey(): array
    {
        return $this->key;
    }
}
