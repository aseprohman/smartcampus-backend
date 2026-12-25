<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Application\Commands\MigrateIamMongoCollectionsCommand;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Console\OutputStyle;
use Illuminate\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler as ExceptionHandlerContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

final class MigrateIamMongoCollectionsCommandTest extends TestCase
{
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
                    'login_attempts' => 'login_attempts',
                ],
            ],
        ]));
        $container->instance(ExceptionHandlerContract::class, new class implements ExceptionHandlerContract
        {
            public function report(Throwable $e): void {}

            public function shouldReport(Throwable $e): bool
            {
                return false;
            }

            public function render($request, Throwable $e)
            {
                throw $e;
            }

            public function renderForConsole($output, Throwable $e): void {}
        });

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    public function test_handle_uses_laravel_mongo_connection_and_completes(): void
    {
        $database = new FakeMongoMigrationDatabase;
        DB::swap(new FakeMongoMigrationDatabaseManager($database));

        $command = new MigrateIamMongoCollectionsCommand;
        $buffer = new BufferedOutput;
        $input = new ArrayInput([]);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($this->outputStyle($buffer));

        self::assertSame(MigrateIamMongoCollectionsCommand::SUCCESS, $command->handle());

        $output = $buffer->fetch();

        self::assertStringContainsString('Processing collection: audit_events', $output);
        self::assertStringContainsString('Created collection [audit_events].', $output);
        self::assertStringContainsString('IAM MongoDB collection migration completed.', $output);
        self::assertContains('login_attempts', $database->listCollectionNames());
    }

    public function test_handle_skips_existing_equivalent_indexes_even_with_different_names(): void
    {
        $database = new FakeMongoMigrationDatabase;
        $database->createCollection('audit_events');
        $database->selectCollection('audit_events')->seedIndex(
            'audit_events_event_id_index',
            ['event_id' => 1],
        );

        DB::swap(new FakeMongoMigrationDatabaseManager($database));

        $command = new MigrateIamMongoCollectionsCommand;
        $buffer = new BufferedOutput;
        $input = new ArrayInput(['--only' => 'audit_events']);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($this->outputStyle($buffer));

        self::assertSame(MigrateIamMongoCollectionsCommand::SUCCESS, $command->handle());

        $output = $buffer->fetch();

        self::assertStringContainsString('skipped index audit_event_id_unique', $output);
        self::assertCount(5, $database->selectCollection('audit_events')->nonPrimaryIndexes());
    }

    private function outputStyle(BufferedOutput $buffer): OutputStyle
    {
        return new OutputStyle(new ArrayInput([]), $buffer);
    }
}

final class FakeMongoMigrationDatabaseManager
{
    public function __construct(
        private readonly FakeMongoMigrationDatabase $database,
    ) {}

    public function connection(?string $name = null): object
    {
        return new class($this->database)
        {
            public function __construct(
                private readonly FakeMongoMigrationDatabase $database,
            ) {}

            public function getDatabase(?string $name = null): FakeMongoMigrationDatabase
            {
                return $this->database;
            }
        };
    }
}

final class FakeMongoMigrationDatabase
{
    /**
     * @var array<string, FakeMongoMigrationCollection>
     */
    private array $collections = [];

    public function selectCollection(string $name): FakeMongoMigrationCollection
    {
        return $this->collections[$name] ??= new FakeMongoMigrationCollection($name);
    }

    public function createCollection(string $name, array $options = []): void
    {
        $this->collections[$name] = $this->selectCollection($name);
    }

    public function dropCollection(string $name): void
    {
        unset($this->collections[$name]);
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
            array_keys($this->collections),
        );
    }

    public function command(object $command): void {}

    /**
     * @return list<string>
     */
    public function listCollectionNames(): array
    {
        return array_keys($this->collections);
    }
}

final class FakeMongoMigrationCollection
{
    /**
     * @var array<int, FakeMongoMigrationIndex>
     */
    private array $indexes = [];

    public function __construct(
        private readonly string $name,
    ) {
        $this->indexes[] = new FakeMongoMigrationIndex('_id_', ['_id' => 1]);
    }

    /**
     * @return array<int, FakeMongoMigrationIndex>
     */
    public function listIndexes(): array
    {
        return $this->indexes;
    }

    public function createIndex(array $key, array $options = []): void
    {
        $this->indexes[] = new FakeMongoMigrationIndex(
            (string) ($options['name'] ?? $this->name.'_index_'.count($this->indexes)),
            $key,
        );
    }

    public function seedIndex(string $name, array $key): void
    {
        $this->indexes[] = new FakeMongoMigrationIndex($name, $key);
    }

    /**
     * @return array<int, FakeMongoMigrationIndex>
     */
    public function nonPrimaryIndexes(): array
    {
        return array_values(array_filter(
            $this->indexes,
            static fn (FakeMongoMigrationIndex $index): bool => $index->getName() !== '_id_',
        ));
    }
}

final class FakeMongoMigrationIndex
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
