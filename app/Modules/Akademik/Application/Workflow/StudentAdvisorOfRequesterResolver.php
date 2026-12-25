<?php

namespace App\Modules\Akademik\Application\Workflow;

use App\Core\Workflow\Domain\Contracts\ActorResolverInterface;
use App\Core\Workflow\Domain\ValueObjects\ActorCandidate;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;
use Illuminate\Support\Facades\DB;

final class StudentAdvisorOfRequesterResolver implements ActorResolverInterface
{
    public function code(): string
    {
        return 'academic.student_advisor_of_requester';
    }

    public function validateParameters(array $parameters): void {}

    public function resolve(ActorResolutionContext $context, array $parameters = []): ActorResolutionResult
    {
        $row = DB::table('iam_users_mapping as student_map')
            ->join('mahasiswa as students', 'students.id', '=', 'student_map.id_mahasiswa')
            ->join('dosen_staff as advisors', 'advisors.id', '=', 'students.id_dosen_wali')
            ->join('iam_users_mapping as advisor_map', 'advisor_map.id_dosen_staff', '=', 'advisors.id')
            ->join('iam_users as users', 'users.id', '=', 'advisor_map.id_iam_users')
            ->where('student_map.id_iam_users', $context->requesterUserId)
            ->where('users.status', 'active')
            ->whereNull('students.deleted_at')->whereNull('advisors.deleted_at')
            ->select(['users.id as user_id', 'students.id as student_id', 'advisors.id as advisor_staff_id'])
            ->first();

        if ($row === null) {
            return new ActorResolutionResult([]);
        }

        return new ActorResolutionResult([new ActorCandidate((int) $row->user_id, [
            'resolver' => $this->code(), 'student_id' => (int) $row->student_id, 'advisor_staff_id' => (int) $row->advisor_staff_id,
        ])]);
    }
}
