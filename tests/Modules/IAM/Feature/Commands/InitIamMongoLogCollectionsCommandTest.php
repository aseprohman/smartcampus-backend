<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Application\Commands\InitIamMongoLogCollectionsCommand;
use App\Modules\IAM\Application\Services\IamMongoLogService;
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

final class InitIamMongoLogCollectionsCommandTest extends TestCase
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

    public function test_handle_runs_dry_run_without_archive_by_default(): void
    {
        $database = new FakeMongoDatabase;
        DB::swap(new FakeMongoDatabaseManager($database));

        $command = new InitIamMongoLogCollectionsCommand(new IamMongoLogService);
        $buffer = new BufferedOutput;
        $input = new ArrayInput(['--dry-run' => '1']);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($this->outputStyle($buffer));

        self::assertSame(InitIamMongoLogCollectionsCommand::SUCCESS, $command->handle());

        $output = $buffer->fetch();

        self::assertStringContainsString('audit_events', $output);
        self::assertStringContainsString('planned', $output);
        self::assertStringNotContainsString('audit_events_archive', $output);
        self::assertStringContainsString('IAM MongoDB log initialization dry-run completed.', $output);
        self::assertSame([], $database->listCollectionNames());
    }

    public function test_handle_runs_with_archive_option_and_reports_success(): void
    {
        $database = new FakeMongoDatabase;
        DB::swap(new FakeMongoDatabaseManager($database));

        $command = new InitIamMongoLogCollectionsCommand(new IamMongoLogService);
        $buffer = new BufferedOutput;
        $input = new ArrayInput(['--with-archive' => '1']);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($this->outputStyle($buffer));

        self::assertSame(InitIamMongoLogCollectionsCommand::SUCCESS, $command->handle());

        $output = $buffer->fetch();

        self::assertStringContainsString('audit_events_archive', $output);
        self::assertStringContainsString('ensured', $output);
        self::assertStringContainsString('IAM MongoDB log initialization completed.', $output);
        self::assertCount(12, $database->listCollectionNames());
    }

    public function test_handle_returns_failure_when_initialization_throws(): void
    {
        DB::swap(new class
        {
            public function connection(?string $name = null): object
            {
                return new class
                {
                    public function getDatabase(): never
                    {
                        throw new \RuntimeException('mongo unavailable');
                    }
                };
            }
        });

        $command = new InitIamMongoLogCollectionsCommand(new IamMongoLogService);
        $buffer = new BufferedOutput;
        $command->setInput(new ArrayInput([]));
        $command->setOutput($this->outputStyle($buffer));

        self::assertSame(InitIamMongoLogCollectionsCommand::FAILURE, $command->handle());
        self::assertStringContainsString('IAM MongoDB log initialization failed.', $buffer->fetch());
    }

    private function outputStyle(BufferedOutput $buffer): OutputStyle
    {
        return new OutputStyle(new ArrayInput([]), $buffer);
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
