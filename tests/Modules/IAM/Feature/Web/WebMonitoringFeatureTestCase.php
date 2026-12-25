<?php

namespace Tests\Modules\IAM\Feature\Web;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

abstract class WebMonitoringFeatureTestCase extends IamFeatureTestCase
{
    protected function createWebSuperuser(array $attributes = []): IamUsers
    {
        $user = $this->createUser(array_merge([
            'username' => 'superuser-'.Str::lower(Str::random(6)),
            'email' => Str::lower(Str::random(6)).'@example.test',
            'user_type' => 'super_admin',
            'status' => 'active',
            'is_system' => false,
        ], $attributes));

        $role = IamRoles::query()->firstOrCreate(
            ['code' => 'super_admin'],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Super Admin',
                'status' => 'active',
                'is_system' => true,
                'is_assignable' => false,
                'metadata' => [],
            ]
        );

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $user->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();

        return $user->fresh(['roles']);
    }

    protected function createWebUser(array $attributes = []): IamUsers
    {
        return $this->createUser(array_merge([
            'username' => 'user-'.Str::lower(Str::random(6)),
            'email' => Str::lower(Str::random(6)).'@example.test',
            'user_type' => 'user',
            'status' => 'active',
            'is_system' => false,
        ], $attributes));
    }
}
