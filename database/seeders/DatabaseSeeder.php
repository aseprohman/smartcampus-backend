<?php

namespace Database\Seeders;

use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\Helpdesk\Infrastructure\Database\Seeders\HelpdeskDatabaseSeeder;
use App\Modules\IAM\Infrastructure\Database\Seeders\IAMDatabaseSeeder;
use App\Modules\Library\Infrastructure\Database\Seeders\LibraryDatabaseSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(IAMDatabaseSeeder::class);
        $this->call(LibraryDatabaseSeeder::class);
        $this->call(HelpdeskDatabaseSeeder::class);
        $this->call(EOfficeDatabaseSeeder::class);
    }
}
