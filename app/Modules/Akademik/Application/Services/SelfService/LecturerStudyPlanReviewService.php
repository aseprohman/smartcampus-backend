<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LecturerStudyPlanReviewService
{
    public function __construct(private readonly EffectiveLecturerAdvisoryService $advisories) {}

    /** @return array<string, mixed> */
    public function workspace(int $lecturerId, ?int $academicPeriodId): array
    {
        $periodId = $this->academicPeriodId($academicPeriodId);
        $plans = $this->authorizedPlans($lecturerId)
            ->with(['mahasiswa.hrBiodata', 'mahasiswa.prodi', 'mahasiswa.prodiKelas', 'tahunAkademik'])
            ->withCount('krsMahasiswaMatkul')
            ->withSum('krsMahasiswaMatkul as total_sks', 'sks')
            ->where('id_tahun_akademik', $periodId)
            ->orderByRaw("CASE WHEN is_approve IS NULL THEN 0 WHEN is_approve = false THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (KrsMahasiswa $plan): array => $this->summary($plan))
            ->values();

        return [
            'academic_period' => $this->period($periodId),
            'summary' => [
                'total' => $plans->count(),
                'pending' => $plans->where('status', 'pending')->count(),
                'approved' => $plans->where('status', 'approved')->count(),
                'rejected' => $plans->where('status', 'rejected')->count(),
            ],
            'records' => $plans->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function detail(int $lecturerId, int $studyPlanId): array
    {
        $plan = $this->authorizedPlans($lecturerId)
            ->with([
                'mahasiswa.hrBiodata',
                'mahasiswa.prodi',
                'mahasiswa.prodiKelas',
                'tahunAkademik',
                'krsMahasiswaMatkul.matkul',
                'krsMahasiswaMatkul.jadwalKelasMatkul.hari',
                'krsMahasiswaMatkul.jadwalKelasMatkul.ruangan',
                'krsMahasiswaMatkul.jadwalKelasMatkul.jadwalKelasDosen.dosen.hrBiodata',
            ])
            ->findOrFail($studyPlanId);

        $courses = $plan->krsMahasiswaMatkul
            ->map(fn (KrsMahasiswaMatkul $course): array => $this->course($course))
            ->sortBy([['day_order', 'asc'], ['start_time', 'asc'], ['course_name', 'asc']])
            ->values();

        return [
            ...$this->summary($plan),
            'academic_period' => $this->period((int) $plan->id_tahun_akademik),
            'notes' => $plan->keterangan,
            'approved_at' => $plan->tgl_approve?->toIso8601String(),
            'summary' => [
                'course_count' => $courses->count(),
                'credit_count' => $courses->sum('credits'),
                'approved_count' => $courses->where('status', 'approved')->count(),
                'rejected_count' => $courses->where('status', 'rejected')->count(),
            ],
            'courses' => $courses->all(),
        ];
    }

    /** @param array{decision:string, notes?:string|null} $payload */
    public function reviewCourse(int $lecturerId, int $studyPlanId, int $courseId, array $payload): array
    {
        DB::transaction(function () use ($lecturerId, $studyPlanId, $courseId, $payload): void {
            $plan = $this->authorizedPlans($lecturerId)->lockForUpdate()->findOrFail($studyPlanId);
            $course = KrsMahasiswaMatkul::query()
                ->where('id_krs_mahasiswa', $plan->getKey())
                ->lockForUpdate()
                ->findOrFail($courseId);
            $approved = $payload['decision'] === 'approve';

            $course->forceFill([
                'is_approve' => $approved,
                'status' => $approved ? 'approve' : 'reject',
                'notes' => $approved ? null : trim((string) ($payload['notes'] ?? '')),
            ])->saveOrFail();

            $plan->forceFill([
                'is_approve' => null,
                'status' => 'draft',
                'tgl_approve' => null,
            ])->saveOrFail();
        });

        return $this->detail($lecturerId, $studyPlanId);
    }

    /** @param array{decision:string, notes?:string|null} $payload */
    public function reviewPlan(int $lecturerId, int $studyPlanId, array $payload): array
    {
        DB::transaction(function () use ($lecturerId, $studyPlanId, $payload): void {
            $plan = $this->authorizedPlans($lecturerId)->lockForUpdate()->findOrFail($studyPlanId);
            if (! $plan->krsMahasiswaMatkul()->exists()) {
                throw ValidationException::withMessages(['study_plan' => 'Pengajuan KRS belum memiliki mata kuliah.']);
            }

            $approved = $payload['decision'] === 'approve';
            if ($approved) {
                $plan->krsMahasiswaMatkul()->update([
                    'is_approve' => true,
                    'status' => 'approve',
                    'notes' => null,
                    'updated_at' => now(),
                ]);
            }

            $plan->forceFill([
                'is_approve' => $approved,
                'status' => $approved ? 'approve' : 'reject',
                'keterangan' => $approved ? null : trim((string) ($payload['notes'] ?? '')),
                'tgl_approve' => $approved ? now() : null,
            ])->saveOrFail();
        });

        return $this->detail($lecturerId, $studyPlanId);
    }

    private function authorizedPlans(int $lecturerId): Builder
    {
        return $this->advisories->scopeStudyPlans(KrsMahasiswa::query(), $lecturerId);
    }

    private function academicPeriodId(?int $requestedId): int
    {
        $periodId = $requestedId ?: (int) DB::table('vw_smt_aktif')->value('id');
        if ($periodId < 1) {
            throw ValidationException::withMessages(['id_tahun_akademik' => 'Semester aktif belum tersedia.']);
        }

        return $periodId;
    }

    /** @return array<string, mixed> */
    private function summary(KrsMahasiswa $plan): array
    {
        return [
            'id' => (int) $plan->getKey(),
            'student' => [
                'id' => (int) $plan->id_mahasiswa,
                'nim' => $plan->mahasiswa?->nim,
                'name' => $plan->mahasiswa?->hrBiodata?->nama_lengkap,
                'study_program' => $plan->mahasiswa?->prodi?->prodi,
                'class_name' => $plan->mahasiswa?->prodiKelas?->kelas,
            ],
            'academic_period_id' => (int) $plan->id_tahun_akademik,
            'status' => $this->status($plan->is_approve, $plan->status),
            'status_label' => $this->statusLabel($plan->is_approve, $plan->status),
            'course_count' => (int) ($plan->krs_mahasiswa_matkul_count ?? $plan->krsMahasiswaMatkul?->count() ?? 0),
            'credit_count' => (int) ($plan->total_sks ?? $plan->krsMahasiswaMatkul?->sum('sks') ?? 0),
            'submitted_at' => $plan->updated_at?->toIso8601String() ?? $plan->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function course(KrsMahasiswaMatkul $course): array
    {
        $schedule = $course->jadwalKelasMatkul;
        $lecturers = $schedule?->jadwalKelasDosen?->map(static function ($assignment): ?string {
            $lecturer = $assignment->dosen;
            if (! $lecturer instanceof DosenStaff) return null;
            return trim(implode(' ', array_filter([$lecturer->gelar_depan, $lecturer->hrBiodata?->nama_lengkap, $lecturer->gelar_belakang])));
        })->filter()->unique()->values()->all() ?? [];

        return [
            'ref' => (string) $course->getKey(),
            'course_code' => $course->matkul?->kode,
            'course_name' => $course->matkul?->nama_matkul_ind,
            'credits' => (int) ($course->sks ?? 0),
            'practical_credits' => (int) (($course->matkul?->sks_praktikum ?? 0) + ($course->matkul?->sks_praktikum_lapangan ?? 0)),
            'class_name' => $schedule?->kelas,
            'day' => $schedule?->hari?->hari,
            'day_order' => (int) ($schedule?->hari?->nomor_hari ?? 99),
            'start_time' => is_string($schedule?->jam_start) ? substr($schedule->jam_start, 0, 5) : null,
            'end_time' => is_string($schedule?->jam_end) ? substr($schedule->jam_end, 0, 5) : null,
            'room' => $schedule?->ruangan?->nama_ruangan,
            'lecturers' => $lecturers,
            'status' => $this->status($course->is_approve, $course->status),
            'status_label' => $this->statusLabel($course->is_approve, $course->status),
            'notes' => $course->notes,
        ];
    }

    /** @return array<string, mixed>|null */
    private function period(int $periodId): ?array
    {
        $period = DB::table('m_tahun_akademik')->where('id', $periodId)->first();
        return $period ? ['id' => (int) $period->id, 'label' => trim("{$period->tahun_1}/{$period->tahun_2} ".ucfirst(strtolower((string) $period->jenis)))] : null;
    }

    private function status(?bool $approved, ?string $status): string
    {
        if ($approved === true) return 'approved';
        if ($approved === false || in_array(strtolower((string) $status), ['reject', 'rejected'], true)) return 'rejected';
        return 'pending';
    }

    private function statusLabel(?bool $approved, ?string $status): string
    {
        return match ($this->status($approved, $status)) { 'approved' => 'Disetujui', 'rejected' => 'Perlu Koreksi', default => 'Menunggu Review' };
    }
}
