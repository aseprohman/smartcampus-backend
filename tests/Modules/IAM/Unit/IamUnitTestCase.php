<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Debug\ExceptionHandler as ExceptionHandlerContract;
use Illuminate\Database\Capsule\Manager as CapsuleManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher as EventsDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Str;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use MongoDB\Client as MongoClient;
use MongoDB\Collection as MongoCollection;
use MongoDB\Database as MongoDatabase;
use MongoDB\Model\BSONDocument;
use PHPUnit\Framework\TestCase;
use Throwable;

abstract class IamUnitTestCase extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected Container $container;

    protected ?CapsuleManager $capsule = null;

    protected ?DatabaseManager $databaseManager = null;

    protected ?MongoClient $mongoClient = null;

    protected ?MongoDatabase $mongoDatabase = null;

    protected string $mongoCollectionPrefix = '';

    /**
     * @var array<string, string>
     */
    private static array $environment = [];

    protected function bootBaseContainer(array $config = []): void
    {
        $this->loadEnvironment();

        $this->mongoCollectionPrefix = 'zz_iam_test_'.Str::lower(Str::random(10)).'_';

        $this->container = new Container;
        $this->container->instance('config', new ConfigRepository(array_replace_recursive([
            'audit' => [
                'detail_connection' => 'mongodb',
                'collections' => [
                    'audit_events' => $this->mongoCollectionPrefix.'audit_events',
                    'security_events' => $this->mongoCollectionPrefix.'security_events',
                    'activity_logs' => $this->mongoCollectionPrefix.'activity_logs',
                    'api_request_logs' => $this->mongoCollectionPrefix.'api_request_logs',
                    'integration_events' => $this->mongoCollectionPrefix.'integration_events',
                    'job_events' => $this->mongoCollectionPrefix.'job_events',
                ],
                'queue' => [
                    'connection' => 'redis',
                    'queue' => 'audit',
                ],
            ],
            'iam' => [
                'route_prefix' => 'api/iam',
                'public_route_names' => [
                    'iam.auth.login',
                    'iam.auth.verify-mfa',
                    'iam.auth.refresh',
                    'iam.oauth.tokens.refresh-legacy',
                ],
                'command_lock_seconds' => 3600,
                'log_retention_days' => 90,
                'log_archive_chunk_size' => 500,
            ],
            'queue' => [
                'default' => 'redis',
                'connections' => [
                    'redis' => [
                        'driver' => 'sync',
                    ],
                ],
            ],
            'database' => [
                'default' => 'pgsql',
                'connections' => [
                    'pgsql' => [
                        'driver' => 'pgsql',
                        'host' => $this->envValue('DB_HOST', '127.0.0.1'),
                        'port' => $this->envValue('DB_PORT', '5432'),
                        'database' => $this->envValue('DB_DATABASE', 'superapps_kampus'),
                        'username' => $this->envValue('DB_USERNAME', 'superapps_kampus'),
                        'password' => $this->envValue('DB_PASSWORD', ''),
                        'charset' => $this->envValue('DB_CHARSET', 'utf8'),
                        'prefix' => '',
                        'prefix_indexes' => true,
                        'search_path' => 'public',
                        'sslmode' => $this->envValue('DB_SSLMODE', 'prefer'),
                    ],
                    'mongodb' => [
                        'driver' => 'mongodb',
                        'dsn' => $this->envValue('MONGODB_URI'),
                        'host' => $this->envValue('MONGODB_HOST', '127.0.0.1'),
                        'port' => (int) $this->envValue('MONGODB_PORT', '27017'),
                        'database' => $this->envValue('MONGODB_DATABASE', 'superapps_kampus'),
                        'username' => $this->envValue('MONGODB_USERNAME'),
                        'password' => $this->envValue('MONGODB_PASSWORD'),
                        'options' => [
                            'database' => $this->envValue('MONGODB_AUTH_DATABASE', 'admin'),
                        ],
                    ],
                ],
            ],
        ], $config)));
        $this->container->instance('request', Request::create('/'));
        $this->container->instance('events', new EventsDispatcher($this->container));
        $this->container->instance('db.transactions', new DatabaseTransactionsManager);
        $this->container->instance(ExceptionHandlerContract::class, new class implements ExceptionHandlerContract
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
        $this->container->instance(BusDispatcher::class, new class implements BusDispatcher
        {
            public function dispatch($command): mixed
            {
                return $command;
            }

            public function dispatchSync($command, $handler = null): mixed
            {
                return $command;
            }

            public function dispatchNow($command, $handler = null): mixed
            {
                return $command;
            }

            public function dispatchAfterResponse($command, $handler = null): void
            {
                //
            }

            public function chain($jobs = null): mixed
            {
                return $jobs;
            }

            public function hasCommandHandler($command): bool
            {
                return false;
            }

            public function getCommandHandler($command): mixed
            {
                return null;
            }

            public function pipeThrough(array $pipes): static
            {
                return $this;
            }

            public function map(array $map): static
            {
                return $this;
            }
        });

        Container::setInstance($this->container);
        Facade::setFacadeApplication($this->container);
    }

    protected function bootLiveDatabase(): CapsuleManager
    {
        $capsule = new CapsuleManager;
        $capsule->addConnection((array) config('database.connections.pgsql'), 'pgsql');
        $capsule->getDatabaseManager()->setDefaultConnection('pgsql');
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $this->capsule = $capsule;
        $this->databaseManager = $capsule->getDatabaseManager();

        Facade::clearResolvedInstance('db');
        $this->container->instance('db', $this->databaseManager);
        DB::swap($this->databaseFacadeProxy());
        Model::setConnectionResolver($this->databaseManager);

        $this->databaseManager->connection('pgsql')->setTransactionManager($this->container['db.transactions']);
        $this->databaseManager->connection('pgsql')->beginTransaction();

        return $capsule;
    }

    protected function bootSqliteDatabase(): CapsuleManager
    {
        return $this->bootLiveDatabase();
    }

    protected function arrayCacheMock(): void
    {
        Cache::swap(new CacheRepository(new ArrayStore));
    }

    protected function mockMongoDbConnection(): void
    {
        DB::swap($this->databaseFacadeProxy());
    }

    protected function mongoCollectionName(string $key): string
    {
        return (string) config('audit.collections.'.$key, $key);
    }

    public function mongoCollection(string $name): MongoCollection
    {
        return $this->mongoDatabase()->selectCollection($name);
    }

    protected function mongoCollectionByKey(string $key): MongoCollection
    {
        return $this->mongoCollection($this->mongoCollectionName($key));
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>|null
     */
    protected function latestMongoDocumentByKey(string $key, array $filter = []): ?array
    {
        $document = $this->mongoCollectionByKey($key)->findOne($filter, [
            'sort' => ['created_at' => -1],
        ]);

        return $this->mongoDocumentToArray($document);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function mongoDocumentToArray(mixed $document): ?array
    {
        if (! $document instanceof BSONDocument && ! is_array($document) && ! is_object($document)) {
            return null;
        }

        return json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function createPasswordPolicy(array $attributes = []): IamPasswordPolicies
    {
        $policy = new IamPasswordPolicies;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $policy->id = (int) $attributes['id'];
        }
        $policy->code = (string) ($attributes['code'] ?? 'test-policy-'.Str::lower(Str::random(8)));
        $policy->name = (string) ($attributes['name'] ?? 'Test Policy');
        $policy->min_length = (int) ($attributes['min_length'] ?? 8);
        $policy->require_uppercase = (bool) ($attributes['require_uppercase'] ?? true);
        $policy->require_lowercase = (bool) ($attributes['require_lowercase'] ?? true);
        $policy->require_numbers = (bool) ($attributes['require_numbers'] ?? true);
        $policy->require_symbols = (bool) ($attributes['require_symbols'] ?? false);
        $policy->password_history_count = (int) ($attributes['password_history_count'] ?? 0);
        $policy->min_age_days = (int) ($attributes['min_age_days'] ?? 0);
        $policy->lockout_attempts = $attributes['lockout_attempts'] ?? null;
        $policy->lockout_duration_minutes = $attributes['lockout_duration_minutes'] ?? null;
        $policy->status = (string) ($attributes['status'] ?? 'active');
        $policy->is_default = (bool) ($attributes['is_default'] ?? false);
        $policy->metadata = $attributes['metadata'] ?? [];
        $policy->save();

        return $policy;
    }

    protected function createUser(array $attributes = []): IamUsers
    {
        $policy = $attributes['password_policy_id'] ?? null;

        if ($policy === 'auto') {
            $policy = $this->createPasswordPolicy()->id;
        }

        $user = new IamUsers;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $user->id = (int) $attributes['id'];
        }
        $user->uid = (string) ($attributes['uid'] ?? Str::uuid());
        $user->username = (string) ($attributes['username'] ?? 'test-user-'.Str::lower(Str::random(8)));
        $user->email = (string) ($attributes['email'] ?? Str::lower(Str::random(8)).'@example.test');
        $user->password_hash = (string) ($attributes['password_hash'] ?? 'hashed-password');
        $user->status = (string) ($attributes['status'] ?? 'active');
        $user->user_type = (string) ($attributes['user_type'] ?? 'user');
        $user->is_system = (bool) ($attributes['is_system'] ?? false);
        $user->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $user->id_iam_password_policies = $policy;
        $user->must_change_password = (bool) ($attributes['must_change_password'] ?? false);
        $user->metadata = $attributes['metadata'] ?? [];
        $user->save();

        return $user;
    }

    protected function createRole(array $attributes = []): IamRoles
    {
        $role = new IamRoles;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $role->id = (int) $attributes['id'];
        }
        $role->code = (string) ($attributes['code'] ?? 'test-role-'.Str::lower(Str::random(8)));
        $role->name = (string) ($attributes['name'] ?? 'Test Role');
        $role->status = (string) ($attributes['status'] ?? 'active');
        $role->is_system = (bool) ($attributes['is_system'] ?? false);
        $role->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $role->metadata = $attributes['metadata'] ?? [];
        $role->save();

        return $role;
    }

    protected function createPermission(array $attributes = []): IamPermissions
    {
        $code = (string) ($attributes['code'] ?? 'test.permission.'.Str::lower(Str::random(8)));
        $segments = array_values(array_filter(explode('.', $code), static fn (string $segment): bool => $segment !== ''));
        $permission = new IamPermissions;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $permission->id = (int) $attributes['id'];
        }
        $permission->code = $code;
        $permission->name = (string) ($attributes['name'] ?? Str::headline($code));
        $permission->description = $attributes['description'] ?? null;
        $permission->module = (string) ($attributes['module'] ?? ($segments[0] ?? 'iam'));
        $permission->category = (string) ($attributes['category'] ?? ($segments[1] ?? 'test'));
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->sort_order = (int) ($attributes['sort_order'] ?? 0);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        if (($attributes['with_route_permission'] ?? true) !== false) {
            IamRoutesPermissions::query()->updateOrCreate(
                [
                    'method' => (string) ($attributes['route_method'] ?? 'TEST'),
                    'uri_pattern' => (string) ($attributes['route_uri_pattern'] ?? '__tests__/permissions/'.str_replace('.', '/', $code)),
                ],
                [
                    'id_iam_permissions' => $permission->getKey(),
                ]
            );
        }

        return $permission;
    }

    protected function createAccessScopeType(array $attributes = []): IamAccessScopeTypes
    {
        $scopeType = new IamAccessScopeTypes;
        if (array_key_exists('id', $attributes) && is_numeric((string) $attributes['id'])) {
            $scopeType->id = (int) $attributes['id'];
        }
        $scopeType->code = (string) ($attributes['code'] ?? 'scope-'.Str::lower(Str::random(8)));
        $scopeType->name = (string) ($attributes['name'] ?? 'Test Scope');
        $scopeType->description = $attributes['description'] ?? null;
        $scopeType->status = (string) ($attributes['status'] ?? 'active');
        $scopeType->is_system = (bool) ($attributes['is_system'] ?? false);
        $scopeType->sort_order = (int) ($attributes['sort_order'] ?? 0);
        $scopeType->metadata = $attributes['metadata'] ?? [];
        $scopeType->save();

        return $scopeType;
    }

    protected function createOAuthClient(array $attributes = []): OAuthClient
    {
        $client = new OAuthClient;
        $client->id = (string) ($attributes['id'] ?? $attributes['client_id'] ?? Str::uuid());
        $client->name = (string) ($attributes['name'] ?? 'Test Client');
        $client->secret = $attributes['client_secret_hash'] ?? $attributes['secret'] ?? null;
        $client->provider = $attributes['provider'] ?? (string) config('iam.passport.user_provider', 'passport_users');
        $client->grant_types = $attributes['grant_types'] ?? ['authorization_code'];
        $client->redirect_uris = $attributes['redirect_uris'] ?? ['https://example.test/callback'];
        $client->revoked = (bool) ($attributes['revoked'] ?? (($attributes['status'] ?? 'active') !== 'active'));
        $client->save();

        return $client;
    }

    protected function tearDown(): void
    {
        $this->rollbackPostgres();
        $this->dropMongoArtifacts();

        parent::tearDown();
    }

    private function loadEnvironment(): void
    {
        if (self::$environment !== []) {
            return;
        }

        $path = $this->repoRoot().'/.env';
        if (! is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $trimmed, 2));
            self::$environment[$key] = trim($value, "\"'");
        }
    }

    private function repoRoot(): string
    {
        return dirname(__DIR__, 4);
    }

    private function envValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$environment)) {
            return self::$environment[$key];
        }

        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return $value === false || $value === null || $value === '' ? $default : $value;
    }

    private function databaseFacadeProxy(): object
    {
        return new class($this->databaseManager, $this->mongoConnectionProxy())
        {
            public function __construct(
                private readonly ?DatabaseManager $databaseManager,
                private readonly object $mongoConnection,
            ) {}

            public function connection(?string $name = null): mixed
            {
                if ($name === 'mongodb') {
                    return $this->mongoConnection;
                }

                return $this->databaseManager?->connection($name);
            }

            public function afterCommit(callable $callback): void
            {
                $callback();
            }

            public function __call(string $method, array $arguments): mixed
            {
                return $this->databaseManager?->{$method}(...$arguments);
            }
        };
    }

    private function mongoConnectionProxy(): object
    {
        return new class($this)
        {
            public function __construct(
                private readonly IamUnitTestCase $testCase,
            ) {}

            public function getDatabase(): MongoDatabase
            {
                return $this->testCase->mongoDatabase();
            }

            public function getCollection(string $name): MongoCollection
            {
                return $this->testCase->mongoCollection($name);
            }
        };
    }

    private function mongoDatabase(): MongoDatabase
    {
        if ($this->mongoDatabase instanceof MongoDatabase) {
            return $this->mongoDatabase;
        }

        $config = (array) config('database.connections.mongodb', []);
        $databaseName = (string) ($config['database'] ?? 'superapps_kampus');

        if (isset($config['dsn']) && is_string($config['dsn']) && trim($config['dsn']) !== '') {
            $this->mongoClient = new MongoClient($config['dsn'], [], $config['options'] ?? []);
        } else {
            $credentials = '';
            if (! empty($config['username'])) {
                $credentials = rawurlencode((string) $config['username']);

                if (! empty($config['password'])) {
                    $credentials .= ':'.rawurlencode((string) $config['password']);
                }

                $credentials .= '@';
            }

            $dsn = sprintf(
                'mongodb://%s%s:%s',
                $credentials,
                (string) ($config['host'] ?? '127.0.0.1'),
                (string) ($config['port'] ?? 27017),
            );

            $this->mongoClient = new MongoClient($dsn, [], $config['options'] ?? []);
        }

        $this->mongoDatabase = $this->mongoClient->selectDatabase($databaseName);

        return $this->mongoDatabase;
    }

    private function rollbackPostgres(): void
    {
        if (! $this->databaseManager instanceof DatabaseManager) {
            return;
        }

        $connection = $this->databaseManager->connection('pgsql');

        while ($connection->transactionLevel() > 0) {
            $connection->rollBack();
        }
    }

    private function dropMongoArtifacts(): void
    {
        if (! $this->mongoClient instanceof MongoClient && ! $this->mongoDatabase instanceof MongoDatabase) {
            return;
        }

        foreach ((array) config('audit.collections', []) as $collection) {
            $this->dropMongoCollection((string) $collection);
            $this->dropMongoCollection((string) $collection.'_archive');
        }
    }

    private function dropMongoCollection(string $name): void
    {
        try {
            $this->mongoDatabase()->dropCollection($name);
        } catch (Throwable) {
            //
        }
    }

    private function normalizeUuid(mixed $value): string
    {
        if (is_string($value) && Str::isUuid($value)) {
            return $value;
        }

        return (string) Str::uuid();
    }
}
