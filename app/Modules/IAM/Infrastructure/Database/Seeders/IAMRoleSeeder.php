<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

final class IAMRoleSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('iam_roles')) {
            return;
        }

        foreach ($this->roles() as $definition) {
            $role = IamRoles::query()
                ->withTrashed()
                ->firstOrNew([
                    'code' => $definition['code'],
                ]);

            $role->code = $definition['code'];
            $role->name = $definition['name'];
            $role->description = $definition['description'];
            $role->status = 'active';
            $role->is_system = true;
            $role->is_assignable = $definition['is_assignable'];
            $role->metadata = $definition['metadata'];
            $role->deleted_at = null;
            $role->save();
        }
    }

    /**
     * @return array<int, array{
     *     code: string,
     *     name: string,
     *     description: string,
     *     is_assignable: bool,
     *     metadata: array<string, mixed>|null
     * }>
     */
    private function roles(): array
    {
        return [
            [
                'code' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Full administrative access to the platform.',
                'is_assignable' => false,
                'metadata' => ['tier' => 'system'],
            ],
            [
                'code' => 'iam_admin',
                'name' => 'IAM Administrator',
                'description' => 'Manages IAM users, roles, permissions, and access scope configuration.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'administration'],
            ],
            [
                'code' => 'security_admin',
                'name' => 'Security Administrator',
                'description' => 'Handles security controls, monitoring, and authentication hardening.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'security'],
            ],
            [
                'code' => 'academic_admin',
                'name' => 'Academic Administrator',
                'description' => 'Academic operations role with minimal IAM self-service access.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'academic'],
            ],
            [
                'code' => 'faculty_operator',
                'name' => 'Faculty Operator',
                'description' => 'Faculty-level operational role with minimal IAM self-service access.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'academic'],
            ],
            [
                'code' => 'study_program_operator',
                'name' => 'Study Program Operator',
                'description' => 'Study program operational role with minimal IAM self-service access.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'academic'],
            ],
            [
                'code' => 'lecturer',
                'name' => 'Lecturer',
                'description' => 'Lecturer role with minimal IAM self-service access.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'academic'],
            ],
            [
                'code' => 'staff',
                'name' => 'Staff',
                'description' => 'Staff role linked to a dosen/staff identity.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'general'],
            ],
            [
                'code' => 'student',
                'name' => 'Student',
                'description' => 'Student role with minimal IAM self-service access.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'academic'],
            ],
            [
                'code' => 'pmb',
                'name' => 'PMB Applicant',
                'description' => 'Admission applicant role linked to a PMB candidate identity.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'admission'],
            ],
            [
                'code' => 'employee',
                'name' => 'Employee',
                'description' => 'Employee role with minimal IAM self-service access.',
                'is_assignable' => true,
                'metadata' => ['tier' => 'general'],
            ],
            [
                'code' => 'external_app',
                'name' => 'External Application',
                'description' => 'Non-human integration role for external application identities.',
                'is_assignable' => false,
                'metadata' => ['tier' => 'integration'],
            ],
        ];
    }
}
