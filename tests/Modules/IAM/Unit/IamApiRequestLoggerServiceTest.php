<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamApiRequestLoggerService;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

final class IamApiRequestLoggerServiceTest extends TestCase
{
    private ApiRequestLoggerFakeMongoDatabase $database;

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'audit' => [
                'detail_connection' => 'mongodb',
                'collections' => [
                    'api_request_logs' => 'api_request_logs',
                ],
                'masking' => [
                    'authorization',
                    'token',
                ],
            ],
        ]));

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $this->database = new ApiRequestLoggerFakeMongoDatabase;
        DB::swap(new ApiRequestLoggerFakeMongoDatabaseManager($this->database));
    }

    public function test_log_writes_compact_payload_with_human_readable_sizes(): void
    {
        $logger = new IamApiRequestLoggerService(new IamMongoLogService);

        $logger->log([
            'correlation_id' => 'corr-api-1',
            'route_name' => 'iam.auth.login',
            'path' => 'api/iam/auth/login',
            'method' => 'POST',
            'status_code' => 401,
            'duration_ms' => 92,
            'request_size' => 96256,
            'response_size' => 221,
            'actor_id' => null,
            'actor_type' => null,
            'ip' => '10.89.0.3',
            'user_agent' => 'curl/8.18.0',
        ]);

        $document = $this->database->collection('api_request_logs')->findOne(['_id' => 'corr-api-1']);

        self::assertSame('corr-api-1', $document['_id']);
        self::assertSame('corr-api-1', $document['correlation_id']);
        self::assertSame('iam.auth.login', $document['route_name']);
        self::assertSame('api/iam/auth/login', $document['path']);
        self::assertSame('POST', $document['method']);
        self::assertSame('blocked', $document['status']);
        self::assertSame(401, $document['status_code']);
        self::assertSame(92, $document['duration_ms']);
        self::assertSame('94 KB', $document['request_size']);
        self::assertSame('221 B', $document['response_size']);
        self::assertSame('10.89.0.3', $document['ip']);
        self::assertSame('curl/8.18.0', $document['user_agent']);
        self::assertArrayNotHasKey('event_id', $document);
        self::assertArrayNotHasKey('metadata', $document);
    }

    public function test_log_formats_mb_sizes_and_failed_status(): void
    {
        $logger = new IamApiRequestLoggerService(new IamMongoLogService);

        $logger->log([
            'correlation_id' => 'corr-api-2',
            'route_name' => 'iam.auth.refresh',
            'path' => 'api/iam/auth/refresh',
            'method' => 'POST',
            'status_code' => 503,
            'request_size' => 1536,
            'response_size' => 1572864,
        ]);

        $document = $this->database->collection('api_request_logs')->findOne(['_id' => 'corr-api-2']);

        self::assertSame('failed', $document['status']);
        self::assertSame('1.5 KB', $document['request_size']);
        self::assertSame('1.5 MB', $document['response_size']);
    }
}

final class ApiRequestLoggerFakeMongoDatabaseManager
{
    public function __construct(
        private readonly ApiRequestLoggerFakeMongoDatabase $database,
    ) {}

    public function connection(?string $name = null): object
    {
        return new class($this->database)
        {
            public function __construct(
                private readonly ApiRequestLoggerFakeMongoDatabase $database,
            ) {}

            public function getDatabase(): ApiRequestLoggerFakeMongoDatabase
            {
                return $this->database;
            }
        };
    }
}

final class ApiRequestLoggerFakeMongoDatabase
{
    /**
     * @var array<string, ApiRequestLoggerFakeMongoCollection>
     */
    private array $collections = [];

    /**
     * @var array<string, ApiRequestLoggerFakeMongoCollection>
     */
    private array $selectedCollections = [];

    public function selectCollection(string $name): ApiRequestLoggerFakeMongoCollection
    {
        return $this->collections[$name]
            ?? $this->selectedCollections[$name]
            ??= new ApiRequestLoggerFakeMongoCollection($name);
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

    public function collection(string $name): ApiRequestLoggerFakeMongoCollection
    {
        return $this->collections[$name] ?? $this->selectedCollections[$name];
    }
}

final class ApiRequestLoggerFakeMongoCollection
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
        $this->indexes[] = new ApiRequestLoggerFakeMongoIndex('_id_', ['_id' => 1]);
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
        $this->indexes[] = new ApiRequestLoggerFakeMongoIndex(
            (string) ($options['name'] ?? $this->name.'_index_'.count($this->indexes)),
            $key
        );
    }

    public function updateOne(array $filter, array $update, array $options = []): void
    {
        $documentId = (string) ($filter['_id'] ?? '');
        $document = $update['$setOnInsert'] ?? $update['$set'] ?? [];

        if ($documentId !== '') {
            $this->documents[$documentId] = $document;
        }
    }

    public function findOne(array $filter): ?array
    {
        $documentId = (string) ($filter['_id'] ?? '');

        return $this->documents[$documentId] ?? null;
    }
}

final class ApiRequestLoggerFakeMongoIndex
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
