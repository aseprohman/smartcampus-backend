<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Commands\DispatchAsyncDocumentParsePathCommand;
use App\Modules\Shared\Application\Services\AsyncDocumentParseDispatchService;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\SharedDocumentsDatabase;
use Tests\TestCase;

final class DispatchAsyncDocumentParsePathCommandTest extends TestCase
{
    use SharedDocumentsDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedDocumentsDatabase();
        config()->set('documents.async_dispatch.sleep_seconds', 10);
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedDocumentsDatabase();

        parent::tearDown();
    }

    public function test_default_loop_uses_ten_second_sleep_between_cycles(): void
    {
        $service = new AsyncDocumentParseDispatchService();

        $command = new class($service) extends DispatchAsyncDocumentParsePathCommand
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

        Http::fake();

        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertSame([10], $command->pauses);
    }
}
