<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

final class IamMongoLogServiceJobEventTest extends TestCase
{
    private StandardJobFakeMongoDatabase $database;

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'audit' => [
                'detail_connection' => 'mongodb',
                'collections' => [
                    'job_events' => 'job_events',
                ],
                'masking' => [
                    'token',
                    'secret',
                ],
            ],
        ]));

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $this->database = new StandardJobFakeMongoDatabase;
        DB::swap(new StandardJobFakeMongoDatabaseManager($this->database));
    }

    public function test_record_standard_job_event_writes_standardized_and_sanitized_document(): void
    {
        $service = new IamMongoLogService;

        $service->recordStandardJobEvent(
            action: 'iam.job.archive_old_logs.failed',
            status: 'failed',
            jobName: 'ArchiveOldIamLogsCommand',
            metadata: [
                'error' => [
                    'secret' => 'do-not-log',
                    'message' => 'archive failed',
                ],
            ],
            correlationId: '98000000-0000-4000-8000-000000000001',
            durationMs: 245,
        );

        $document = $this->database->collection('job_events')->findOne(['action' => 'iam.job.archive_old_logs.failed']);

        self::assertSame('job', $document['event_type']);
        self::assertSame('iam.job.archive_old_logs.failed', $document['action']);
        self::assertSame('failed', $document['status']);
        self::assertSame('98000000-0000-4000-8000-000000000001', $document['correlation_id']);
        self::assertSame('ArchiveOldIamLogsCommand', $document['job']['name']);
        self::assertSame(245, $document['metadata']['duration_ms']);
        self::assertSame('[redacted]', $document['metadata']['error']['secret']);
        self::assertSame('archive failed', $document['metadata']['error']['message']);
    }
}

final class StandardJobFakeMongoDatabaseManager
{
    public function __construct(
        private readonly StandardJobFakeMongoDatabase $database,
    ) {}

    public function connection(?string $name = null): object
    {
        return new class($this->database)
        {
            public function __construct(
                private readonly StandardJobFakeMongoDatabase $database,
            ) {}

            public function getDatabase(): StandardJobFakeMongoDatabase
            {
                return $this->database;
            }
        };
    }
}

final class StandardJobFakeMongoDatabase
{
    /**
     * @var array<string, StandardJobFakeMongoCollection>
     */
    private array $collections = [];

    /**
     * @var array<string, StandardJobFakeMongoCollection>
     */
    private array $selectedCollections = [];

    public function selectCollection(string $name): StandardJobFakeMongoCollection
    {
        return $this->collections[$name]
            ?? $this->selectedCollections[$name]
            ??= new StandardJobFakeMongoCollection($name);
    }

    public function collection(string $name): StandardJobFakeMongoCollection
    {
        return $this->selectCollection($name);
    }
}

final class StandardJobFakeMongoCollection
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
        $this->indexes[] = new StandardJobFakeMongoIndex('_id_', ['_id' => 1]);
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
        $this->indexes[] = new StandardJobFakeMongoIndex(
            (string) ($options['name'] ?? $this->name.'_index_'.count($this->indexes)),
            $key
        );
    }

    public function updateOne(array $filter, array $update, array $options = []): void
    {
        $document = $update['$setOnInsert'] ?? $update['$set'] ?? [];
        $eventId = (string) ($filter['event_id'] ?? $document['event_id'] ?? '');

        if ($eventId !== '' && ! isset($this->documents[$eventId])) {
            $this->documents[$eventId] = $document;
        }
    }

    public function findOne(array $filter): ?array
    {
        foreach ($this->documents as $document) {
            $matches = true;

            foreach ($filter as $key => $expected) {
                if (($document[$key] ?? null) !== $expected) {
                    $matches = false;
                    break;
                }
            }

            if ($matches) {
                return $document;
            }
        }

        return null;
    }
}

final class StandardJobFakeMongoIndex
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
