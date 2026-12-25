<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamAuditActorResolver;

final class IamAuditActorResolverTest extends IamUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer();
        $this->bootLiveDatabase();
    }

    public function test_resolves_relational_integer_actor_identifier(): void
    {
        $user = $this->createUser();

        self::assertSame(
            (int) $user->getKey(),
            (new IamAuditActorResolver)->resolve((string) $user->getKey(), 'created_by'),
        );
    }

    public function test_resolves_uuid_actor_identifier(): void
    {
        $user = $this->createUser();

        self::assertSame(
            (int) $user->getKey(),
            (new IamAuditActorResolver)->resolve((string) $user->uid, 'updated_by'),
        );
    }

    public function test_returns_null_for_invalid_or_unknown_actor_identifier(): void
    {
        $resolver = new IamAuditActorResolver;
        $deletedUser = $this->createUser();
        $deletedUserId = (string) $deletedUser->getKey();
        $deletedUser->delete();

        self::assertNull($resolver->resolve('not-an-actor-id', 'created_by'));
        self::assertNull($resolver->resolve('99999999999999999999', 'created_by'));
        self::assertNull($resolver->resolve($deletedUserId, 'created_by'));
    }

    public function test_preserves_identifier_for_non_actor_columns(): void
    {
        self::assertSame(
            'external-actor',
            (new IamAuditActorResolver)->resolve('external-actor', 'actor_id'),
        );
    }
}
