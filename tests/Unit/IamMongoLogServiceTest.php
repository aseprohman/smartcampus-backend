<?php

namespace Tests\Unit;

use App\Modules\IAM\Application\Services\IamMongoLogService;
use App\Modules\IAM\Infrastructure\Jobs\WriteActivityLogJob;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tests\TestCase;

final class IamMongoLogServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_write_audit_detail_bootstraps_indexes_and_upserts_sanitized_document(): void
    {
        $connection = Mockery::mock();
        $database = Mockery::mock();
        $collection = Mockery::mock();

        DB::shouldReceive('connection')
            ->with('mongodb')
            ->andReturn($connection);

        $connection->shouldReceive('getDatabase')
            ->andReturn($database);

        $connection->shouldReceive('getCollection')
            ->with('audit_events')
            ->andReturn($collection);

        $database->shouldReceive('selectCollection')
            ->with('audit_events')
            ->andReturn($collection);

        $collection->shouldReceive('listIndexes')
            ->andReturn($this->fakeIndexes('audit_events'));

        $collection->shouldNotReceive('createIndex');

        $collection->shouldReceive('updateOne')
            ->once()
            ->with(
                ['event_id' => 'evt-1'],
                Mockery::on(function (array $update): bool {
                    $document = $update['$setOnInsert'] ?? [];

                    return $document['correlation_id'] === 'corr-1'
                        && $document['module'] === 'IAM'
                        && $document['event_type'] === 'audit'
                        && $document['actor']['id'] === 'actor-1'
                        && $document['actor']['type'] === 'user'
                        && $document['entity']['type'] === 'user'
                        && $document['entity']['id'] === 'user-99'
                        && $document['before']['password'] === '[redacted]'
                        && $document['before']['profile']['refresh_token'] === '[redacted]'
                        && $document['after']['token'] === '[redacted]'
                        && $document['metadata']['client_secret'] === '[redacted]'
                        && $document['metadata']['nested']['otp'] === '[redacted]'
                        && $document['action'] === 'login'
                        && $document['status'] === 'success';
                }),
                ['upsert' => true],
            );

        $service = new IamMongoLogService;
        $service->writeAuditDetail([
            'event_id' => 'evt-1',
            'correlation_id' => 'corr-1',
            'actor_id' => 'actor-1',
            'entity_type' => 'user',
            'entity_id' => 'user-99',
            'action' => 'login',
            'status' => 'success',
            'before' => [
                'password' => 'plain-password',
                'profile' => [
                    'refresh_token' => 'plain-refresh-token',
                ],
            ],
            'after' => [
                'token' => 'plain-token',
            ],
            'metadata' => [
                'client_secret' => 'plain-client-secret',
                'nested' => [
                    'otp' => '123456',
                ],
            ],
        ]);
    }

    public function test_write_audit_detail_requires_correlation_id(): void
    {
        DB::shouldReceive('connection')->never();

        $this->expectException(InvalidArgumentException::class);

        (new IamMongoLogService)->writeAuditDetail([
            'event_id' => 'evt-1',
            'actor_id' => 'actor-1',
        ]);
    }

    public function test_write_audit_detail_does_not_throw_when_mongo_connection_is_unavailable(): void
    {
        DB::shouldReceive('connection')
            ->with('mongodb')
            ->andThrow(new \RuntimeException('mongo unavailable'));

        (new IamMongoLogService)->writeAuditDetail([
            'event_id' => 'evt-mongo-down',
            'correlation_id' => 'corr-mongo-down',
            'action' => 'iam.auth.login',
            'status' => 'success',
        ]);

        self::assertTrue(true);
    }

    public function test_write_login_attempt_uses_compact_schema(): void
    {
        $connection = Mockery::mock();
        $database = Mockery::mock();
        $collection = Mockery::mock();

        DB::shouldReceive('connection')
            ->with('mongodb')
            ->andReturn($connection);

        $connection->shouldReceive('getDatabase')
            ->andReturn($database);

        $connection->shouldReceive('getCollection')
            ->with('login_attempts')
            ->andReturn($collection);

        $database->shouldReceive('selectCollection')
            ->with('login_attempts')
            ->andReturn($collection);

        $collection->shouldReceive('listIndexes')
            ->andReturn($this->fakeLoginAttemptIndexes());

        $collection->shouldNotReceive('createIndex');

        $collection->shouldReceive('updateOne')
            ->once()
            ->with(
                ['_id' => 'evt-login-1'],
                Mockery::on(function (array $update): bool {
                    $document = $update['$set'] ?? [];

                    return $document['_id'] === 'evt-login-1'
                        && $document['event_id'] === 'evt-login-1'
                        && $document['correlation_id'] === 'corr-login-1'
                        && $document['name'] === 'login'
                        && $document['status'] === 'succeeded'
                        && $document['reason'] === 'authenticated'
                        && $document['identifier'] === 'member'
                        && $document['identifier_type'] === 'username'
                        && $document['user_id'] === 'user-1'
                        && $document['guard'] === 'api'
                        && $document['remember_me'] === false
                        && $document['client_id'] === 'client-1'
                        && $document['session_id'] === 10
                        && $document['mfa_required'] === false
                        && $document['ip'] === '127.0.0.1'
                        && $document['user_agent'] === 'Unit Test Agent'
                        && $document['expires_at'] === '2026-05-29T00:00:00Z'
                        && ! array_key_exists('metadata', $document)
                        && ! array_key_exists('summary', $document)
                        && ! array_key_exists('message', $document)
                        && ! array_key_exists('created_at', $document);
                }),
                ['upsert' => true],
            );

        (new IamMongoLogService)->writeLoginAttempt([
            'event_id' => 'evt-login-1',
            'correlation_id' => 'corr-login-1',
            'identifier' => 'member',
            'identifier_type' => 'username',
            'action' => 'login',
            'status' => 'succeeded',
            'message' => 'authenticated',
            'attempted_at' => now(),
            'actor' => [
                'id' => 'user-1',
                'type' => 'user',
            ],
            'source' => [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Unit Test Agent',
            ],
            'metadata' => [
                'guard' => 'api',
                'remember_me' => false,
                'reason' => 'authenticated',
                'client_id' => 'client-1',
                'session_id' => 10,
                'mfa_required' => false,
                'expires_at' => '2026-05-29T00:00:00Z',
                'token_issued' => true,
            ],
        ]);
    }

    public function test_write_activity_log_job_normalizes_event_id_and_requires_correlation_id(): void
    {
        $job = new WriteActivityLogJob([
            'correlation_id' => 'corr-3',
        ]);

        $this->assertSame('corr-3', $job->payload['correlation_id']);
        $this->assertIsString($job->payload['event_id']);
        $this->assertNotSame('', $job->payload['event_id']);
    }

    /**
     * @return array<int, object>
     */
    private function fakeIndexes(string $collectionName): array
    {
        return [
            $this->fakeIndex($collectionName.'_event_id_index', ['event_id' => 1]),
            $this->fakeIndex($collectionName.'_correlation_id_index', ['correlation_id' => 1]),
            $this->fakeIndex($collectionName.'_correlation_id_created_at_index', ['correlation_id' => 1, 'created_at' => 1]),
            $this->fakeIndex($collectionName.'_module_index', ['module' => 1]),
            $this->fakeIndex($collectionName.'_actor_id_index', ['actor.id' => 1]),
            $this->fakeIndex($collectionName.'_entity_type_entity_id_index', ['entity.type' => 1, 'entity.id' => 1]),
            $this->fakeIndex($collectionName.'_event_type_index', ['event_type' => 1]),
            $this->fakeIndex($collectionName.'_event_type_status_created_at_index', ['event_type' => 1, 'status' => 1, 'created_at' => 1]),
            $this->fakeIndex($collectionName.'_action_created_at_index', ['action' => 1, 'created_at' => 1]),
            $this->fakeIndex($collectionName.'_status_index', ['status' => 1]),
            $this->fakeIndex($collectionName.'_created_at_index', ['created_at' => 1]),
        ];
    }

    /**
     * @return array<int, object>
     */
    private function fakeLoginAttemptIndexes(): array
    {
        return [
            $this->fakeIndex('login_attempts_event_id_unique', ['event_id' => 1]),
            $this->fakeIndex('login_attempts_correlation_id_index', ['correlation_id' => 1]),
            $this->fakeIndex('login_attempts_identifier_ts_index', ['identifier' => 1, 'ts' => -1]),
            $this->fakeIndex('login_attempts_status_ts_index', ['status' => 1, 'ts' => -1]),
            $this->fakeIndex('login_attempts_user_id_ts_index', ['user_id' => 1, 'ts' => -1]),
            $this->fakeIndex('login_attempts_client_id_ts_index', ['client_id' => 1, 'ts' => -1]),
            $this->fakeIndex('login_attempts_name_ts_index', ['name' => 1, 'ts' => -1]),
        ];
    }

    /**
     * @param  array<string, int>  $key
     */
    private function fakeIndex(string $name, array $key): object
    {
        return new class($name, $key)
        {
            /**
             * @param  array<string, int>  $key
             */
            public function __construct(
                private string $name,
                private array $key,
            ) {}

            public function getName(): string
            {
                return $this->name;
            }

            /**
             * @return array<string, int>
             */
            public function getKey(): array
            {
                return $this->key;
            }
        };
    }
}
