<?php

namespace App\Modules\Akademik\Infrastructure\Database\Seeders;

use App\Modules\Akademik\Application\Actions\KRS\SubmitStudyPlanWorkflowAction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class StudyPlanSubmissionWorkflowInstanceSeeder extends Seeder
{
    private const IDEMPOTENCY_KEY = 'a3000000-0000-4000-8000-000000000001';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The sample workflow instance may only be seeded in local or testing environments.');
        }

        $this->call([
            StudyPlanSubmissionWorkflowSeeder::class,
            StudyPlanSubmissionWorkflowAccessSeeder::class,
        ]);

        if (DB::table('workflow_instances')->where('idempotency_key', self::IDEMPOTENCY_KEY)->exists()) {
            return;
        }

        $candidate = DB::table('krs_mahasiswa as study_plans')
            ->join('iam_users_mapping as mappings', 'mappings.id_mahasiswa', '=', 'study_plans.id_mahasiswa')
            ->join('iam_users as users', 'users.id', '=', 'mappings.id_iam_users')
            ->whereNull('study_plans.deleted_at')
            ->where('users.status', 'active')
            ->whereRaw('study_plans.status::text IN (?, ?)', ['draft', 'reject'])
            ->orderBy('study_plans.id')
            ->select(['study_plans.id as subject_id', 'users.id as requester_user_id'])
            ->first();
        if ($candidate === null) {
            throw new RuntimeException('No active student with a draft/reject KRS is available for the workflow sample.');
        }

        DB::transaction(function () use ($candidate): void {
            $this->assignRole((int) $candidate->requester_user_id, 'student');

            $operatorUserId = DB::table('iam_users as users')
                ->join('iam_user_roles as user_roles', 'user_roles.id_iam_users', '=', 'users.id')
                ->join('iam_roles as roles', 'roles.id', '=', 'user_roles.id_iam_roles')
                ->where('roles.code', 'operator')->where('roles.status', 'active')->where('users.status', 'active')
                ->orderBy('users.id')->value('users.id');
            if ($operatorUserId === null) {
                $operatorUserId = DB::table('iam_users as users')
                    ->join('iam_user_roles as user_roles', 'user_roles.id_iam_users', '=', 'users.id')
                    ->join('iam_roles as roles', 'roles.id', '=', 'user_roles.id_iam_roles')
                    ->where('roles.code', 'super_admin')->where('users.status', 'active')
                    ->orderBy('users.id')->value('users.id');
                if ($operatorUserId === null) {
                    throw new RuntimeException('No active operator or super_admin user is available for the workflow sample.');
                }
                $this->assignRole((int) $operatorUserId, 'operator');
            }
        });

        app(SubmitStudyPlanWorkflowAction::class)->execute(
            (int) $candidate->subject_id,
            (int) $candidate->requester_user_id,
            self::IDEMPOTENCY_KEY,
            ['source' => 'workflow_sample_seeder', 'sample' => true],
        );
    }

    private function assignRole(int $userId, string $roleCode): void
    {
        $roleId = DB::table('iam_roles')->where('code', $roleCode)->where('status', 'active')->value('id');
        if ($roleId === null) {
            throw new RuntimeException("Active IAM role [{$roleCode}] is required by the workflow sample.");
        }

        DB::table('iam_user_roles')->insertOrIgnore([
            'id_iam_users' => $userId,
            'id_iam_roles' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
