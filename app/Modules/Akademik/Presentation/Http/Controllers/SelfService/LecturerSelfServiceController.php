<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\SelfService;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Queries\SelfService\GetLecturerAcademicCalendarQuery;
use App\Modules\Akademik\Application\Queries\SelfService\GetLecturerAcademicProfileQuery;
use App\Modules\Akademik\Application\Queries\SelfService\GetLecturerPortalQuery;
use App\Modules\Akademik\Application\Queries\SelfService\GetLecturerTeachingHistoryQuery;
use App\Modules\Akademik\Application\Services\SelfService\LecturerClassForumService;
use App\Modules\Akademik\Application\Services\SelfService\LecturerRpsManagementService;
use App\Modules\Akademik\Application\Services\SelfService\LecturerStudyPlanReviewService;
use App\Modules\Akademik\Application\Services\SelfService\ResolveLecturerAdvisoryChatService;
use App\Modules\Akademik\Application\Services\SelfService\ResolveLecturerContextService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerAcademicRecordRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerAdvisoryChatRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerClassForumRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerKeyRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerRpsAssessmentRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerRpsMeetingRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerRpsMutationRequest;
use App\Modules\Akademik\Presentation\Http\Requests\SelfService\LecturerStudyPlanReviewRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Kalender\KalenderAkademikResource;
use App\Modules\Chat\Presentation\Http\Resources\ConversationResource;
use App\Modules\HR\Application\Queries\Profil\GetDosenStaffDetailQuery;
use App\Modules\HR\Presentation\Http\Resources\Profil\DosenStaffResource;
use Illuminate\Http\JsonResponse;

final class LecturerSelfServiceController extends ApiController
{
    public function profile(
        LecturerKeyRequest $request,
        ResolveLecturerContextService $context,
        GetDosenStaffDetailQuery $query,
    ): JsonResponse {
        $staff = $query->execute((string) $request->resolveLecturerId($context));

        return $staff === null
            ? $this->error('Profil dosen tidak ditemukan.', 404)
            : $this->success(DosenStaffResource::make($staff)->resolve($request));
    }

    public function context(
        LecturerKeyRequest $request,
        ResolveLecturerContextService $context,
        GetLecturerPortalQuery $query,
    ): JsonResponse {
        $lecturerId = $request->resolveLecturerId($context);
        $payload = $query->context($lecturerId, $request->integer('id_semester') ?: null);

        return $payload === null
            ? $this->error('Profil dosen tidak ditemukan.', 404)
            : $this->success($payload, 'Konteks workspace dosen berhasil dimuat.');
    }

    public function calendarRecords(
        LecturerAcademicRecordRequest $request,
        ResolveLecturerContextService $context,
        GetLecturerAcademicCalendarQuery $query,
    ): JsonResponse {
        $request->resolveLecturerId($context);
        $paginator = $query->records(
            $request->academicPeriodId(),
            (int) ($request->validated('page') ?? 1),
            (int) ($request->validated('per_page') ?? 100),
        );

        return $this->paginated($paginator, array_map(
            fn (KalenderAkademik $model): array => KalenderAkademikResource::make($model)->resolve($request),
            $paginator->items(),
        ));
    }

    public function teachingHistory(
        LecturerAcademicRecordRequest $request,
        ResolveLecturerContextService $context,
        GetLecturerTeachingHistoryQuery $query,
    ): JsonResponse {
        return $this->success(
            $query->execute($request->resolveLecturerId($context), $request->academicPeriodId(), $request->studyProgramId(), $request->validated('search')),
            'Riwayat mengajar dosen berhasil dimuat.',
        );
    }

    public function academicWorkload(LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, GetLecturerAcademicProfileQuery $query): JsonResponse
    {
        return $this->success($query->workload($request->resolveLecturerId($context), $request->academicPeriodId()));
    }

    public function academicCourses(LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, GetLecturerAcademicProfileQuery $query): JsonResponse
    {
        return $this->success($query->courses($request->resolveLecturerId($context), $request->academicPeriodId()));
    }

    public function academicRps(LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, GetLecturerAcademicProfileQuery $query): JsonResponse
    {
        return $this->success($query->rps($request->resolveLecturerId($context), $request->academicPeriodId()));
    }

    public function academicRpsDetail(int $rpsId, LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, GetLecturerAcademicProfileQuery $query): JsonResponse
    {
        $payload = $query->rpsDetail($request->resolveLecturerId($context), $rpsId);

        return $payload === null ? $this->error('RPS tidak ditemukan.', 404) : $this->success($payload);
    }

    public function storeAcademicRps(LecturerRpsMutationRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $id = $service->create($request->resolveLecturerId($context), $request->validated());

        return $this->created(['id' => $id], 'Draft RPS berhasil dibuat.');
    }

    public function updateAcademicRps(int $rpsId, LecturerRpsMutationRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->update($request->resolveLecturerId($context), $rpsId, $request->validated());

        return $this->success(['id' => $rpsId], 'Draft RPS berhasil diperbarui.');
    }

    public function submitAcademicRps(int $rpsId, LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->submit($request->resolveLecturerId($context), $rpsId);

        return $this->success(['id' => $rpsId], 'RPS berhasil diajukan untuk persetujuan.');
    }

    public function deleteAcademicRps(int $rpsId, LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->delete($request->resolveLecturerId($context), $rpsId);

        return $this->success(null, 'Draft RPS berhasil dihapus.');
    }

    public function storeAcademicRpsMeeting(int $rpsId, LecturerRpsMeetingRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $id = $service->saveMeeting($request->resolveLecturerId($context), $rpsId, $request->validated());

        return $this->created(['id' => $id], 'Rencana pertemuan berhasil ditambahkan.');
    }

    public function updateAcademicRpsMeeting(int $rpsId, int $meetingId, LecturerRpsMeetingRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->saveMeeting($request->resolveLecturerId($context), $rpsId, $request->validated(), $meetingId);

        return $this->success(['id' => $meetingId], 'Rencana pertemuan berhasil diperbarui.');
    }

    public function deleteAcademicRpsMeeting(int $rpsId, int $meetingId, LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->deleteMeeting($request->resolveLecturerId($context), $rpsId, $meetingId);

        return $this->success(null, 'Rencana pertemuan berhasil dihapus.');
    }

    public function storeAcademicRpsAssessment(int $rpsId, LecturerRpsAssessmentRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $id = $service->saveAssessment($request->resolveLecturerId($context), $rpsId, $request->validated());

        return $this->created(['id' => $id], 'Komponen penilaian berhasil ditambahkan.');
    }

    public function updateAcademicRpsAssessment(int $rpsId, int $assessmentId, LecturerRpsAssessmentRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->saveAssessment($request->resolveLecturerId($context), $rpsId, $request->validated(), $assessmentId);

        return $this->success(['id' => $assessmentId], 'Komponen penilaian berhasil diperbarui.');
    }

    public function deleteAcademicRpsAssessment(int $rpsId, int $assessmentId, LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, LecturerRpsManagementService $service): JsonResponse
    {
        $service->deleteAssessment($request->resolveLecturerId($context), $rpsId, $assessmentId);

        return $this->success(null, 'Komponen penilaian berhasil dihapus.');
    }

    public function academicHistory(LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, GetLecturerAcademicProfileQuery $query): JsonResponse
    {
        return $this->success($query->history($request->resolveLecturerId($context), $request->academicPeriodId()));
    }

    public function resolveAdvisoryChat(LecturerAdvisoryChatRequest $request, ResolveLecturerContextService $context, ResolveLecturerAdvisoryChatService $service): JsonResponse
    {
        $conversation = $service->execute(
            $request->resolveLecturerId($context),
            (int) $request->validated('student_id'),
            $request->user(),
        );

        return $this->success(
            ConversationResource::make($conversation)->resolve($request),
            'Percakapan perwalian berhasil disiapkan.',
        );
    }

    public function classForums(LecturerKeyRequest $request, ResolveLecturerContextService $context, LecturerClassForumService $service): JsonResponse
    {
        return $this->success(
            $service->workspace($request->resolveLecturerId($context), $request->user()),
            'Workspace forum kelas berhasil dimuat.',
        );
    }

    public function storeClassForum(LecturerClassForumRequest $request, ResolveLecturerContextService $context, LecturerClassForumService $service): JsonResponse
    {
        return $this->created(
            $service->create($request->resolveLecturerId($context), $request->validated(), $request->user()),
            'Topik forum kelas berhasil dibuat.',
        );
    }

    public function advisoryStudyPlans(LecturerAcademicRecordRequest $request, ResolveLecturerContextService $context, LecturerStudyPlanReviewService $service): JsonResponse
    {
        return $this->success($service->workspace($request->resolveLecturerId($context), $request->academicPeriodId()), 'Pengajuan KRS mahasiswa perwalian berhasil dimuat.');
    }

    public function advisoryStudyPlan(int $studyPlanId, LecturerKeyRequest $request, ResolveLecturerContextService $context, LecturerStudyPlanReviewService $service): JsonResponse
    {
        return $this->success($service->detail($request->resolveLecturerId($context), $studyPlanId), 'Detail pengajuan KRS berhasil dimuat.');
    }

    public function reviewAdvisoryStudyPlan(int $studyPlanId, LecturerStudyPlanReviewRequest $request, ResolveLecturerContextService $context, LecturerStudyPlanReviewService $service): JsonResponse
    {
        return $this->success($service->reviewPlan($request->resolveLecturerId($context), $studyPlanId, $request->validated()), 'Review pengajuan KRS berhasil disimpan.');
    }

    public function reviewAdvisoryStudyPlanCourse(int $studyPlanId, int $courseId, LecturerStudyPlanReviewRequest $request, ResolveLecturerContextService $context, LecturerStudyPlanReviewService $service): JsonResponse
    {
        return $this->success($service->reviewCourse($request->resolveLecturerId($context), $studyPlanId, $courseId, $request->validated()), 'Review mata kuliah berhasil disimpan.');
    }
}
