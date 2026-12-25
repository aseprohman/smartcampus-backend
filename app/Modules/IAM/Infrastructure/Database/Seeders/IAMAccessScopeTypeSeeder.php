<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

final class IAMAccessScopeTypeSeeder extends Seeder
{
    private const TYPES = [
        [
            'code' => 'global',
            'name' => 'Global',
            'description' => 'Applies across the full Superapps Kampus tenant.',
            'sort_order' => 10,
        ],
        [
            'code' => 'campus',
            'name' => 'Campus',
            'description' => 'Scoped to a specific campus or branch.',
            'sort_order' => 20,
        ],
        [
            'code' => 'faculty',
            'name' => 'Faculty',
            'description' => 'Scoped to a faculty or school unit.',
            'sort_order' => 30,
        ],
        [
            'code' => 'study_program',
            'name' => 'Study Program',
            'description' => 'Scoped to a study program or major.',
            'sort_order' => 40,
        ],
        [
            'code' => 'unit',
            'name' => 'Unit',
            'description' => 'Scoped to an operational unit or department.',
            'sort_order' => 50,
        ],
        [
            'code' => 'academic_period',
            'name' => 'Academic Period',
            'description' => 'Scoped to a specific academic period or semester.',
            'sort_order' => 60,
        ],
        [
            'code' => 'class',
            'name' => 'Class',
            'description' => 'Scoped to a class, cohort, or section.',
            'sort_order' => 70,
        ],
        [
            'code' => 'owner',
            'name' => 'Owner',
            'description' => 'Scoped to the owning user or principal.',
            'sort_order' => 80,
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('iam_access_scope_types')) {
            return;
        }

        foreach (self::TYPES as $type) {
            $scopeType = IamAccessScopeTypes::withTrashed()->firstOrNew([
                'code' => $type['code'],
            ]);

            $scopeType->fill([
                'name' => $type['name'],
                'description' => $type['description'],
                'status' => 'active',
                'is_system' => true,
                'sort_order' => $type['sort_order'],
                'metadata' => [
                    'seeded' => true,
                    'seed_source' => 'app/Modules/IAM/Infrastructure/Database/Seeders/IAMAccessScopeTypeSeeder.php',
                ],
                'deleted_at' => null,
            ]);

            $scopeType->save();
        }
    }
}
