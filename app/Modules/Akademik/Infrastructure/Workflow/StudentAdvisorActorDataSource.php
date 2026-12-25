<?php

namespace App\Modules\Akademik\Infrastructure\Workflow;

use App\Core\Workflow\Domain\Contracts\WorkflowActorDataSourceInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class StudentAdvisorActorDataSource implements WorkflowActorDataSourceInterface
{
    public function code(): string
    {
        return 'academic.student_advisors';
    }

    public function newQuery(): Builder
    {
        return DB::table('vw_workflow_student_advisors');
    }

    public function actorField(): string
    {
        return 'advisor_user_id';
    }

    public function exposedFields(): array
    {
        return [
            'student_user_id' => 'vw_workflow_student_advisors.student_user_id',
            'student_id' => 'vw_workflow_student_advisors.student_id',
            'advisor_user_id' => 'vw_workflow_student_advisors.advisor_user_id',
            'advisor_staff_id' => 'vw_workflow_student_advisors.advisor_staff_id',
            'advisor_active' => 'vw_workflow_student_advisors.advisor_active',
            'study_program_id' => 'vw_workflow_student_advisors.study_program_id',
        ];
    }

    public function allowedOperators(): array
    {
        return ['eq', 'neq', 'in', 'not_in', 'is_null', 'not_null'];
    }
}
