<?php

namespace Tests\Modules\IAM\Unit;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Actions\SyncRoutePermissionsAction;
use App\Modules\IAM\Application\Commands\ArchiveOldIamLogsCommand;
use App\Modules\IAM\Application\Commands\CleanupExpiredMfaChallengesCommand;
use App\Modules\IAM\Application\Commands\CleanupExpiredOAuthTokensCommand;
use App\Modules\IAM\Application\Commands\CleanupExpiredPasswordResetTokensCommand;
use App\Modules\IAM\Application\Commands\SyncIamRoutePermissionsCommand;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use App\Modules\IAM\Application\Services\PermissionGroupResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaChallenges;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordResetTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Console\Command;
use Illuminate\Console\OutputStyle;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class IamCommandSliceTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootLiveDatabase();
        $this->arrayCacheMock();
        $this->mockMongoDbConnection();
    }

    public function test_cleanup_expired_oauth_tokens_is_idempotent_and_logs_job_event(): void
    {
        $mongoLogService = new IamMongoLogService;

        $this->seedExpiredOAuthRows();

        $command = new CleanupExpiredOAuthTokensCommand($mongoLogService);
        [$outputStyle, $outputBuffer] = $this->commandOutput();
        $command->setOutput($outputStyle);

        self::assertSame(Command::SUCCESS, $command->handle());
        self::assertSame(1, PassportAuthCode::query()->where('revoked', true)->whereKey('aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa')->count());
        self::assertSame(1, PassportToken::query()->where('revoked', true)->whereKey('cccccccc-cccc-cccc-cccc-cccccccccccc')->count());
        self::assertSame(1, PassportRefreshToken::query()->where('revoked', true)->whereKey('eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee')->count());
        $commandOutput = $outputBuffer->fetch();
        self::assertStringContainsString('IAM OAuth cleanup completed: ', $commandOutput);
        self::assertStringContainsString('"auth_codes":1', $commandOutput);
        self::assertStringContainsString('"access_tokens":', $commandOutput);
        self::assertStringContainsString('"refresh_tokens":1', $commandOutput);

        self::assertSame(Command::SUCCESS, $command->handle());
    }

    public function test_cleanup_expired_mfa_and_password_reset_tokens_remove_only_expired_rows(): void
    {
        $mongoLogService = new IamMongoLogService;

        $user = $this->createUser([
            'id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'password_policy_id' => 'auto',
        ]);
        $client = $this->createOAuthClient([
            'id' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb',
            'client_id' => 'iam-command-slice-test-client',
            'name' => 'IAM Command Slice Test Client',
            'type' => 'web',
        ]);

        IamMfaChallenges::query()->insert([
            'id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
            'user_id' => $user->id,
            'mfa_method_id' => null,
            'client_id' => $client->id,
            'token_hash' => 'expired',
            'challenge_type' => 'totp',
            'status' => 'pending',
            'attempt_count' => 0,
            'max_attempts' => null,
            'issued_at' => now()->subDay(),
            'expires_at' => now()->subHour(),
            'used_at' => null,
            'consumed_at' => null,
            'revoked_at' => null,
            'correlation_id' => null,
            'metadata' => json_encode([]),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
        IamMfaChallenges::query()->insert([
            'id' => 'dddddddd-dddd-dddd-dddd-dddddddddddd',
            'user_id' => $user->id,
            'mfa_method_id' => null,
            'client_id' => $client->id,
            'token_hash' => 'active',
            'challenge_type' => 'totp',
            'status' => 'pending',
            'attempt_count' => 0,
            'max_attempts' => null,
            'issued_at' => now(),
            'expires_at' => now()->addHour(),
            'used_at' => null,
            'consumed_at' => null,
            'revoked_at' => null,
            'correlation_id' => null,
            'metadata' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        IamPasswordResetTokens::query()->insert([
            'id' => 'eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee',
            'user_id' => $user->id,
            'token_hash' => 'expired-reset',
            'status' => 'pending',
            'requested_at' => now()->subDay(),
            'expires_at' => now()->subHour(),
            'used_at' => null,
            'revoked_at' => null,
            'correlation_id' => null,
            'metadata' => json_encode([]),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
        IamPasswordResetTokens::query()->insert([
            'id' => 'ffffffff-ffff-ffff-ffff-ffffffffffff',
            'user_id' => $user->id,
            'token_hash' => 'active-reset',
            'status' => 'pending',
            'requested_at' => now(),
            'expires_at' => now()->addHour(),
            'used_at' => null,
            'revoked_at' => null,
            'correlation_id' => null,
            'metadata' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $mfaCommand = new CleanupExpiredMfaChallengesCommand($mongoLogService);
        [$mfaOutputStyle, $mfaOutputBuffer] = $this->commandOutput();
        $mfaCommand->setOutput($mfaOutputStyle);

        $passwordCommand = new CleanupExpiredPasswordResetTokensCommand($mongoLogService);
        [$passwordOutputStyle, $passwordOutputBuffer] = $this->commandOutput();
        $passwordCommand->setOutput($passwordOutputStyle);

        self::assertSame(Command::SUCCESS, $mfaCommand->handle());
        self::assertSame(Command::SUCCESS, $passwordCommand->handle());

        self::assertSame(1, IamMfaChallenges::query()->where('token_hash', 'expired')->where('status', 'expired')->count());
        self::assertSame(1, IamMfaChallenges::query()->where('token_hash', 'active')->where('status', 'pending')->count());
        self::assertNotNull(IamMfaChallenges::query()->where('token_hash', 'expired')->value('revoked_at'));
        self::assertNull(IamMfaChallenges::query()->where('token_hash', 'active')->value('revoked_at'));
        self::assertStringContainsString('IAM MFA challenge cleanup completed: 1', $mfaOutputBuffer->fetch());

        self::assertSame(1, IamPasswordResetTokens::query()->where('token_hash', 'expired-reset')->where('status', 'expired')->count());
        self::assertSame(1, IamPasswordResetTokens::query()->where('token_hash', 'active-reset')->where('status', 'pending')->count());
        self::assertNotNull(IamPasswordResetTokens::query()->where('token_hash', 'expired-reset')->value('revoked_at'));
        self::assertNull(IamPasswordResetTokens::query()->where('token_hash', 'active-reset')->value('revoked_at'));
        self::assertStringContainsString('IAM password reset token cleanup completed: 1', $passwordOutputBuffer->fetch());
    }

    public function test_sync_route_permissions_command_collects_route_bindings_from_middleware(): void
    {
        $mongoLogService = new IamMongoLogService;

        $router = new Router($this->container['events']);
        $route = new Route(['POST'], 'api/iam/roles', ['uses' => static function (): void {}]);
        $route->middleware('permission:iam.command-slice-test.role.store');
        $route->name('iam.command-slice-test.role.store');
        $router->getRoutes()->add($route);

        $transactionManager = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return $callback();
            }
        };
        $cacheService = new IamCacheService;
        $auditLogger = new IamAuditLoggerService($mongoLogService);
        $action = new SyncRoutePermissionsAction($transactionManager, $cacheService, $auditLogger, new PermissionGroupResolver());

        $permission = new IamPermissions();
        $permission->id = 33333333;
        $permission->code = 'iam.command-slice-test.role.store';
        $permission->name = 'IAM Role Store';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->metadata = [];
        $permission->created_at = now();
        $permission->updated_at = now();
        $permission->deleted_at = null;
        $permission->save();

        DB::swap(new class
        {
            public function afterCommit(callable $callback): void
            {
                $callback();
            }

            public function __call(string $method, array $arguments): mixed
            {
                return null;
            }
        });

        $command = new SyncIamRoutePermissionsCommand($router, $action, $mongoLogService);
        [$outputStyle, $outputBuffer] = $this->commandOutput();
        $input = new ArrayInput(['--replace-existing' => '1']);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($outputStyle);

        self::assertSame(Command::SUCCESS, $command->handle());

        $routePermission = IamRoutesPermissions::query()->first();
        $commandOutput = $outputBuffer->fetch();

        self::assertNotNull($routePermission);
        self::assertSame('POST', $routePermission->method);
        self::assertSame('api/iam/roles', $routePermission->uri_pattern);
        self::assertSame('iam.command-slice-test.role.store', $routePermission->permission_code);
        self::assertNotNull($routePermission->permission);
        self::assertMatchesRegularExpression('/"deleted_count":[0-9]+/', $commandOutput);
        self::assertStringContainsString('"touched_permission_codes":["iam.command-slice-test.role.store"]', $commandOutput);
        self::assertStringContainsString('"synced_count":1', $commandOutput);
    }

    public function test_archive_old_iam_logs_archives_and_prunes_old_login_attempts(): void
    {
        $mongoLogService = new IamMongoLogService;

        $this->seedArchiveableMongoDocuments();

        $command = new ArchiveOldIamLogsCommand($mongoLogService);
        [$outputStyle, $outputBuffer] = $this->commandOutput();
        $input = new ArrayInput(['--days' => '90', '--batch' => '500']);
        $input->bind($command->getDefinition());
        $command->setInput($input);
        $command->setOutput($outputStyle);

        self::assertSame(Command::SUCCESS, $command->handle());

        $auditEventsCollection = $this->mongoCollection($this->mongoCollectionName('audit_events'));
        $auditEventsArchiveCollection = $this->mongoCollection($this->mongoCollectionName('audit_events').'_archive');
        $commandOutput = $outputBuffer->fetch();

        self::assertSame(1, $auditEventsCollection->countDocuments([]));
        self::assertSame(1, $auditEventsArchiveCollection->countDocuments([]));
        self::assertNull($this->mongoDocument($auditEventsCollection, ['event_id' => 'old-audit-event']));
        $freshAuditEvent = $this->mongoDocument($auditEventsCollection, ['event_id' => 'fresh-audit-event']);
        $archivedAuditEvent = $this->mongoDocument($auditEventsArchiveCollection, ['event_id' => 'old-audit-event']);
        self::assertNotNull($freshAuditEvent);
        self::assertNotNull($archivedAuditEvent);
        self::assertSame('fresh-audit-event', $freshAuditEvent['event_id']);
        self::assertSame('old-audit-event', $archivedAuditEvent['event_id']);
        self::assertArrayHasKey('archived_at', $archivedAuditEvent);
        self::assertStringContainsString('"'.$this->mongoCollectionName('audit_events').'":1', $commandOutput);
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
        $auditEventsCollection = $this->mongoCollection($this->mongoCollectionName('audit_events'));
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
            [
                '_id' => 'fresh-audit-event',
                'event_id' => 'fresh-audit-event',
                'event_key' => 'fresh-audit-event',
                'correlation_id' => 'corr-fresh',
                'event_type' => 'audit',
                'action' => 'iam.user.updated',
                'status' => 'success',
                'summary' => 'Fresh audit event',
                'created_at' => new UTCDateTime(now()->subDay()->getTimestamp() * 1000),
                'updated_at' => new UTCDateTime(now()->subDay()->getTimestamp() * 1000),
                'metadata' => ['note' => 'keep me'],
            ],
        ]);
    }

    private function seedExpiredOAuthRows(): void
    {
        $user = $this->createUser([
            'id' => '11111111-1111-1111-1111-111111111111',
            'password_policy_id' => 'auto',
        ]);
        $client = $this->createOAuthClient([
            'id' => '22222222-2222-2222-2222-222222222222',
            'client_id' => 'iam-command-slice-test-oauth-client',
            'name' => 'IAM Command Slice Test OAuth Client',
            'type' => 'web',
        ]);

        $expired = now()->subDay();
        $fresh = now()->addDay();

        PassportAuthCode::query()->insert([
            'id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => json_encode([]),
            'revoked' => false,
            'expires_at' => $expired,
        ]);
        PassportAuthCode::query()->insert([
            'id' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb',
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => json_encode([]),
            'revoked' => false,
            'expires_at' => $fresh,
        ]);

        PassportToken::query()->insert([
            'id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => json_encode([]),
            'name' => null,
            'revoked' => false,
            'expires_at' => $expired,
            'created_at' => $expired,
            'updated_at' => $expired,
        ]);
        PassportToken::query()->insert([
            'id' => 'dddddddd-dddd-dddd-dddd-dddddddddddd',
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => json_encode([]),
            'name' => null,
            'revoked' => false,
            'expires_at' => $fresh,
            'created_at' => $fresh,
            'updated_at' => $fresh,
        ]);

        PassportRefreshToken::query()->insert([
            'id' => 'eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee',
            'access_token_id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
            'revoked' => false,
            'expires_at' => $expired,
        ]);
        PassportRefreshToken::query()->insert([
            'id' => 'ffffffff-ffff-ffff-ffff-ffffffffffff',
            'access_token_id' => 'dddddddd-dddd-dddd-dddd-dddddddddddd',
            'revoked' => false,
            'expires_at' => $fresh,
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
