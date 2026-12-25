<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Application\Commands\ArchiveOldIamLogsCommand;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use Illuminate\Console\Command;
use Illuminate\Console\OutputStyle;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Modules\IAM\Unit\IamUnitTestCase;

final class ArchiveOldIamLogsJobEventTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootLiveDatabase();
        $this->arrayCacheMock();
        $this->mockMongoDbConnection();
    }

    public function test_archive_command_records_standardized_success_job_event(): void
    {
        $this->seedArchiveableMongoDocuments();

        $command = new ArchiveOldIamLogsCommand(new IamMongoLogService);
        [$outputStyle, $outputBuffer] = $this->commandOutput();
        $input = new ArrayInput(['--days' => '90', '--batch' => '500']);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($outputStyle);

        self::assertSame(Command::SUCCESS, $command->handle());

        $jobEvent = $this->mongoDocument($this->mongoCollectionByKey('job_events'), ['action' => 'iam.job.archive_old_logs.success']);

        self::assertNotNull($jobEvent);
        self::assertSame('success', $jobEvent['status']);
        self::assertSame(ArchiveOldIamLogsCommand::class, $jobEvent['job']['name']);
        self::assertArrayHasKey('duration_ms', $jobEvent['metadata']);
        self::assertArrayHasKey('archived_total', $jobEvent['metadata']);
        self::assertStringContainsString('IAM log archive completed:', $outputBuffer->fetch());
    }

    /**
     * @return array{0: OutputStyle, 1: BufferedOutput}
     */
    private function commandOutput(): array
    {
        $buffer = new BufferedOutput;

        return [new OutputStyle(new ArrayInput([]), $buffer), $buffer];
    }

    private function seedArchiveableMongoDocuments(): void
    {
        $auditEventsCollection = $this->mongoCollectionByKey('audit_events');
        $auditEventsCollection->deleteMany([]);
        $auditEventsCollection->insertMany([
            [
                '_id' => 'old-audit-event',
                'event_id' => 'old-audit-event',
                'event_key' => 'old-audit-event',
                'correlation_id' => 'corr-old',
                'event_type' => 'audit',
                'action' => 'iam.user.created',
                'status' => 'success',
                'summary' => 'Old audit event',
                'created_at' => new UTCDateTime(now()->subDays(120)->getTimestamp() * 1000),
                'updated_at' => new UTCDateTime(now()->subDays(120)->getTimestamp() * 1000),
                'metadata' => ['note' => 'archive me'],
            ],
        ]);
    }

    private function mongoDocument(Collection $collection, array $filter): ?array
    {
        $document = $collection->findOne($filter);

        if ($document === null) {
            return null;
        }

        return json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
