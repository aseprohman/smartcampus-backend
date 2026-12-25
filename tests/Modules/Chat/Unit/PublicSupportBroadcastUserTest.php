<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Infrastructure\Auth\PublicSupportBroadcastUser;
use PHPUnit\Framework\TestCase;

final class PublicSupportBroadcastUserTest extends TestCase
{
    public function test_broadcast_identity_contains_only_the_support_session_identifier(): void
    {
        $user = new PublicSupportBroadcastUser('session-1');

        self::assertSame('session_id', $user->getAuthIdentifierName());
        self::assertSame('session-1', $user->getAuthIdentifier());
        self::assertSame('', $user->getAuthPassword());
        self::assertNull($user->getRememberToken());
    }
}
