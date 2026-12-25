<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

final class IamMongoLogServiceInitTest extends TestCase
{
    private FakeMongoDatabase $database;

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
            ],
        ]));

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $this->database = new FakeMongoDatabase;
        DB::swap(new FakeMongoDatabaseManager($this->database));
    }

    public function test_log_collections_returns_config_driven_primary_and_archive_names(): void
    {
        $service = new IamMongoLogService;

        self::assertSame([
            'audit_events',
            'security_events',
            'activity_logs',
            'api_request_logs',
            'integration_events',
            'job_events',
        ], $service->logCollections());

        self::assertSame([
            'audit_events',
            'security_events',
            'activity_logs',
            'api_request_logs',
            'integration_events',
            'job_events',
            'audit_events_archive',
            'security_events_archive',
            'activity_logs_archive',
            'api_request_logs_archive',
            'integration_events_archive',
            'job_events_archive',
        ], $service->logCollections(true));
    }

    public function test_initialize_collections_dry_run_returns_plan_without_creating_collections(): void
    {
        $service = new IamMongoLogService;

        $report = $service->initializeCollections(withArchive: true, dryRun: true);

        self::assertCount(12, $report);
        self::assertSame('planned', $report[0]['status']);
        self::assertTrue($report[6]['archive']);
        self::assertSame([], $this->database->listCollectionNames());

        foreach ($report as $entry) {
            foreach ($entry['indexes'] as $index) {
                self::assertSame('planned', $index['status']);
            }
        }
    }

    public function test_initialize_collections_creates_primary_and_archive_collections_idempotently(): void
    {
        $service = new IamMongoLogService;

        $firstRun = $service->initializeCollections(withArchive: true);
        $secondRun = $service->initializeCollections(withArchive: true);

        self::assertCount(12, $firstRun);
        self::assertCount(12, $secondRun);
        self::assertSame($service->logCollections(true), $this->database->listCollectionNames());

        foreach ($firstRun as $entry) {
            self::assertSame('ensured', $entry['status']);
        }

        foreach ($secondRun as $entry) {
            self::assertSame('skipped', $entry['status']);
        }
    }
}

final class FakeMongoDatabaseManager
{
    public function __construct(
        private readonly FakeMongoDatabase $database,
    ) {}

    public function connection(?string $name = null): object
    {
        return new class($this->database)
        {
            public function __construct(
                private readonly FakeMongoDatabase $database,
            ) {}

            public function getDatabase(): FakeMongoDatabase
            {
                return $this->database;
            }
        };
    }
}

final class FakeMongoDatabase
{
    /**
     * @var array<string, FakeMongoCollection>
     */
    private array $collections = [];

    /**
     * @var array<string, FakeMongoCollection>
     */
    private array $selectedCollections = [];

    public function selectCollection(string $name): FakeMongoCollection
    {
        return $this->collections[$name]
            ?? $this->selectedCollections[$name]
            ??= new FakeMongoCollection($name);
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

    /**
     * @return array<int, string>
     */
    public function listCollectionNames(): array
    {
        return array_keys($this->collections);
    }
}

final class FakeMongoCollection
{
    /**
     * @var array<int, object>
     */
    private array $indexes = [];

    public function __construct(
        private readonly string $name,
    ) {
        $this->indexes[] = new FakeMongoIndex('_id_', ['_id' => 1]);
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
        $this->indexes[] = new FakeMongoIndex(
            (string) ($options['name'] ?? $this->name.'_index_'.count($this->indexes)),
            $key
        );
    }
}

final class FakeMongoIndex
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
