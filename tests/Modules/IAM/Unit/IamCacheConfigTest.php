<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamRedisKeyFactory;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

final class IamCacheConfigTest extends TestCase
{
    public function test_default_cache_config_values_are_safe(): void
    {
        $config = require dirname(__DIR__, 4).'/config/iam.php';

        self::assertSame(15, $config['login_snapshot_cache_ttl_minutes']);
        self::assertSame(900, $config['cache']['ttl_seconds']);
        self::assertSame(3600, $config['cache']['route_permission_ttl_seconds']);
        self::assertSame(86400, $config['cache_invalidation']['idempotency_ttl_seconds']);
        self::assertFalse($config['cache_observability']['enabled']);
    }

    public function test_environment_code_override_is_supported(): void
    {
        $container = new Container;
        $container->instance('config', new ConfigRepository([
            'app' => [
                'env' => 'testing',
            ],
            'iam' => [
                'cache' => [
                    'prefix_env' => 'qa',
                ],
            ],
        ]));
        Container::setInstance($container);

        $factory = new IamRedisKeyFactory;

        self::assertSame('qa', $factory->environmentCode());
    }
}
