<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Commands\SyncMongoDocumentChunksCommand;
use App\Modules\Shared\Application\Services\MongoDocumentChunkSyncService;
use App\Modules\Shared\Application\Services\TransientMongoDocumentChunkSourceException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\FakeDocumentChunkMongoSource;
use Tests\Support\SharedMongoChunkSyncDatabase;
use Tests\TestCase;

final class SyncMongoDocumentChunksCommandTest extends TestCase
{
    use SharedMongoChunkSyncDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedMongoChunkSyncDatabase();
        config()->set('documents.mongo_chunk_sync.sleep_seconds', 10);
        config()->set('documents.mongo_chunk_sync.cursor_cache_key', 'tests:shared:documents:mongo-chunk-sync:cursor');
        config()->set('documents.mongo_chunk_sync.retry_backlog_cache_key', 'tests:shared:documents:mongo-chunk-sync:retry-backlog');
        config()->set('documents.mongo_chunk_sync.lock_cache_key', 'tests:shared:documents:mongo-chunk-sync:lock');
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedMongoChunkSyncDatabase();

        parent::tearDown();
    }

    public function test_default_loop_uses_ten_second_sleep_between_cycles(): void
    {
        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource([]));

        $command = new class($service) extends SyncMongoDocumentChunksCommand
        {
            /**
             * @var list<int>
             */
            public array $pauses = [];

            protected function shouldContinue(int $iteration): bool
            {
                return $iteration < 2;
            }

            protected function pause(int $seconds): void
            {
                $this->pauses[] = $seconds;
            }
        };

        $command->setLaravel($this->app);

        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertSame([10], $command->pauses);
    }

    public function test_non_once_loop_continues_after_transient_failure(): void
    {
        $service = new MongoDocumentChunkSyncService(
            (new FakeDocumentChunkMongoSource([]))->failFetchAfter([
                new TransientMongoDocumentChunkSourceException('transient fetch failure'),
            ]),
        );

        $command = new class($service) extends SyncMongoDocumentChunksCommand
        {
            /**
             * @var list<int>
             */
            public array $pauses = [];

            protected function shouldContinue(int $iteration): bool
            {
                return $iteration < 2;
            }

            protected function pause(int $seconds): void
            {
                $this->pauses[] = $seconds;
            }
        };

        $command->setLaravel($this->app);

        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertSame([10], $command->pauses);
        self::assertStringContainsString('transient fetch failure', $tester->getDisplay());
        self::assertStringContainsString('Mongo document chunk sync cycle completed.', $tester->getDisplay());
    }

    public function test_reset_state_is_only_applied_on_first_iteration_of_loop(): void
    {
        $service = new MongoDocumentChunkSyncService(new FakeDocumentChunkMongoSource([]));

        \Illuminate\Support\Facades\Cache::forever((string) config('documents.mongo_chunk_sync.cursor_cache_key'), '6a1d71c5b922e980ff6fba1a');
        \Illuminate\Support\Facades\Cache::forever((string) config('documents.mongo_chunk_sync.retry_backlog_cache_key'), ['6a1d71c5b922e980ff6fba1b']);

        $command = new class($service) extends SyncMongoDocumentChunksCommand
        {
            /**
             * @var list<int>
             */
            public array $pauses = [];

            protected function shouldContinue(int $iteration): bool
            {
                return $iteration < 2;
            }

            protected function pause(int $seconds): void
            {
                $this->pauses[] = $seconds;
            }
        };

        $command->setLaravel($this->app);

        $tester = new CommandTester($command);
        $tester->execute(['--reset-state' => true]);

        self::assertSame([10], $command->pauses);
        self::assertSame(1, substr_count($tester->getDisplay(), 'Resetting Mongo document chunk sync state.'));
    }
}
