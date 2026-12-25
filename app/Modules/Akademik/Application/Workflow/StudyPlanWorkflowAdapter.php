<?php

namespace App\Modules\Akademik\Application\Workflow;

use App\Core\Workflow\Domain\Contracts\WorkflowSubjectAdapterInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use App\Core\Workflow\Domain\ValueObjects\WorkflowHookContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowSubjectSnapshot;
use Illuminate\Support\Facades\DB;

final class StudyPlanWorkflowAdapter implements WorkflowSubjectAdapterInterface
{
    public function subjectType(): string
    {
        return 'academic.study_plan';
    }

    public function lock(SubjectReference $subject): WorkflowSubjectSnapshot
    {
        $row = DB::table('krs_mahasiswa')->where('id', $subject->id)->whereNull('deleted_at')->lockForUpdate()->first();
        if ($row === null) {
            throw new WorkflowException('Study plan subject not found.', 'WORKFLOW_SUBJECT_NOT_FOUND', 404);
        }

        return new WorkflowSubjectSnapshot([
            'id' => (int) $row->id, 'student_id' => (int) $row->id_mahasiswa,
            'study_program_id' => (int) $row->id_prodi, 'academic_period_id' => (int) $row->id_tahun_akademik,
            'status' => (string) $row->status,
        ]);
    }

    public function onSubmitted(WorkflowHookContext $context): void
    {
        $status = (string) ($context->subjectSnapshot->data['status'] ?? '');
        if (! in_array($status, ['draft', 'reject'], true)) {
            throw new WorkflowException('Study plan is not submit-ready.', 'INVALID_SUBJECT_STATE', 409);
        }
        DB::table('krs_mahasiswa')->where('id', $context->subject->id)->update([
            'status' => 'draft', 'is_approve' => null, 'tgl_approve' => null, 'updated_at' => now(),
        ]);
    }

    public function onApproved(WorkflowHookContext $context): void
    {
        DB::table('krs_mahasiswa')->where('id', $context->subject->id)->update([
            'status' => 'approve', 'is_approve' => true, 'tgl_approve' => now(), 'updated_at' => now(),
        ]);
    }

    public function onRejected(WorkflowHookContext $context): void
    {
        DB::table('krs_mahasiswa')->where('id', $context->subject->id)->update([
            'status' => 'reject', 'is_approve' => false, 'updated_at' => now(),
        ]);
    }

    public function onCompleted(WorkflowHookContext $context): void {}
}
