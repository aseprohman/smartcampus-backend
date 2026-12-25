<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;

final class IAMPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Permission groups are derived from route-permission bindings and are
        // created by IAMRoutePermissionSeeder / route sync flows.
    }
}
