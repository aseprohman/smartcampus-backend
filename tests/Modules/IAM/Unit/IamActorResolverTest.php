<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Http\Request;

final class IamActorResolverTest extends IamUnitTestCase
{
    public function test_actor_returns_authenticated_user_instance(): void
    {
        $resolver = new IamActorResolver;
        $request = Request::create('/api/iam/auth/me', 'GET');
        $user = new IamUsers;
        $user->id = 374;
        $user->uid = '0f0e7e3b-85fa-4d25-a8ef-8d7f1f1d1734';
        $request->setUserResolver(static fn (): IamUsers => $user);

        self::assertSame($user, $resolver->actor($request));
        self::assertSame('0f0e7e3b-85fa-4d25-a8ef-8d7f1f1d1734', $resolver->actorId($request));
    }

    public function test_actor_id_falls_back_to_auth_identifier_when_uid_is_blank(): void
    {
        $resolver = new IamActorResolver;
        $request = Request::create('/api/iam/auth/me', 'GET');
        $user = new IamUsers;
        $user->id = 374;
        $user->uid = ' ';
        $request->setUserResolver(static fn (): IamUsers => $user);

        self::assertSame('374', $resolver->actorId($request));
    }

    public function test_actor_id_returns_null_without_authenticated_user(): void
    {
        $resolver = new IamActorResolver;
        $request = Request::create('/api/iam/auth/me', 'GET');

        self::assertNull($resolver->actor($request));
        self::assertNull($resolver->actorId($request));
    }
}
