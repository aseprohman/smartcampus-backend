<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Composite, query-only analytics projection. The dashboard shape is not a
 * generic CRUD/read-model row, so aggregation remains at the query boundary.
 */
final readonly class GetKurikulumAnalyticsOverviewQuery
{
    private const EXPECTED_MEETINGS = 16;

    /**
     * @param array{id_prodi?: int|null, id_kurikulum?: int|null, id_tahun_akademik?: int|null, course_limit?: int} $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters = []): array
    {
        $scope = $this->resolveScope($filters);
        $curriculumId = $scope['id_kurikulum'];
        $periodId = $scope['id_tahun_akademik'];

        $alignment = $this->alignment($curriculumId, $periodId);
        $allCourses = $this->courseReadiness($curriculumId, $periodId);
        $courses = $allCourses->take(max(5, min((int) ($filters['course_limit'] ?? 25), 100)));
        $status = $this->statusBreakdown($curriculumId, $periodId);
        $ready = $allCourses->where('readiness_score', '>=', 80)->count();
        $totalCourses = $this->curriculumCourses($curriculumId)->count();

        return [
            'as_of' => now()->toIso8601String(),
            'effective_filters' => $scope,
            'filter_options' => $this->filterOptions($scope['id_prodi']),
            'metrics' => [
                'alignment_percentage' => $alignment['percentage'],
                'unmapped_sub_cpmk' => $alignment['unmapped_sub_cpmk'],
                'rps_ready' => $ready,
                'rps_total' => $totalCourses,
                'rps_ready_percentage' => $this->percentage($ready, $totalCourses),
                'mapped_cpl' => $alignment['mapped_cpl'],
                'total_cpl' => $alignment['cpl'],
                'mapped_cpl_percentage' => $this->percentage($alignment['mapped_cpl'], $alignment['cpl']),
                'follow_up_count' => $allCourses->where('readiness_score', '<', 80)->count(),
                'high_priority_count' => $allCourses->where('readiness_score', '<', 50)->count(),
            ],
            'alignment_flow' => [
                ['key' => 'profil_lulusan', 'label' => 'Profil Lulusan', 'value' => $alignment['profil_lulusan']],
                ['key' => 'cpl', 'label' => 'CPL', 'value' => $alignment['cpl']],
                ['key' => 'cpmk', 'label' => 'CPMK', 'value' => $alignment['cpmk']],
                ['key' => 'sub_cpmk', 'label' => 'Sub-CPMK', 'value' => $alignment['sub_cpmk']],
                ['key' => 'assessment', 'label' => 'Asesmen', 'value' => $alignment['assessment']],
            ],
            'coverage' => $this->coverage($curriculumId),
            'rps_status' => $status,
            'issues' => $this->issues($curriculumId, $periodId, $alignment, $allCourses),
            'course_readiness' => $courses->values()->all(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{id_prodi: int|null, prodi: string|null, id_kurikulum: int|null, kurikulum: string|null, id_tahun_akademik: int|null, tahun_akademik: string|null}
     */
    private function resolveScope(array $filters): array
    {
        $periodId = isset($filters['id_tahun_akademik']) ? (int) $filters['id_tahun_akademik'] : null;
        if ($periodId === null) {
            $periodId = DB::table('m_tahun_akademik')
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->orderByDesc('id')
                ->value('id');
            $periodId = $periodId === null ? null : (int) $periodId;
        }

        $curriculum = DB::table('m_kurikulum as curriculum')
            ->leftJoin('m_prodi as program', 'program.id', '=', 'curriculum.id_prodi')
            ->select([
                'curriculum.id', 'curriculum.id_prodi', 'curriculum.kurikulum',
                'program.prodi',
            ])
            ->whereNull('curriculum.deleted_at')
            ->when(isset($filters['id_kurikulum']), fn (Builder $query): Builder => $query->where('curriculum.id', (int) $filters['id_kurikulum']))
            ->when(isset($filters['id_prodi']), fn (Builder $query): Builder => $query->where('curriculum.id_prodi', (int) $filters['id_prodi']))
            ->orderByDesc('curriculum.is_active')
            ->orderByDesc('curriculum.tahun')
            ->first();

        $period = $periodId === null ? null : DB::table('m_tahun_akademik')->where('id', $periodId)->first();

        return [
            'id_prodi' => $curriculum === null ? ($filters['id_prodi'] ?? null) : (int) $curriculum->id_prodi,
            'prodi' => $curriculum?->prodi,
            'id_kurikulum' => $curriculum === null ? null : (int) $curriculum->id,
            'kurikulum' => $curriculum?->kurikulum,
            'id_tahun_akademik' => $periodId,
            'tahun_akademik' => $period === null ? null : trim(sprintf('%s/%s %s', $period->tahun_1, $period->tahun_2, $period->jenis)),
        ];
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function filterOptions(?int $programId): array
    {
        $programs = DB::table('m_kurikulum as curriculum')
            ->join('m_prodi as program', 'program.id', '=', 'curriculum.id_prodi')
            ->whereNull('curriculum.deleted_at')->whereNull('program.deleted_at')
            ->select(['program.id', 'program.prodi as label'])->distinct()->orderBy('program.prodi')->get()
            ->map(fn (object $row): array => ['id' => (int) $row->id, 'label' => (string) $row->label])->all();

        $curricula = DB::table('m_kurikulum')
            ->whereNull('deleted_at')
            ->when($programId !== null, fn (Builder $query): Builder => $query->where('id_prodi', $programId))
            ->select(['id', 'id_prodi', 'kurikulum', 'tahun', 'is_active'])
            ->orderByDesc('is_active')->orderByDesc('tahun')->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'id_prodi' => (int) $row->id_prodi,
                'label' => (string) $row->kurikulum,
                'is_active' => (bool) $row->is_active,
            ])->all();

        $periods = DB::table('m_tahun_akademik')->whereNull('deleted_at')
            ->select(['id', 'tahun_1', 'tahun_2', 'jenis', 'is_active'])->orderByDesc('id')->limit(12)->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'label' => trim(sprintf('%s/%s %s', $row->tahun_1, $row->tahun_2, $row->jenis)),
                'is_active' => (bool) $row->is_active,
            ])->all();

        return ['study_programs' => $programs, 'curricula' => $curricula, 'academic_periods' => $periods];
    }

    /** @return array<string, int|float> */
    private function alignment(?int $curriculumId, ?int $periodId): array
    {
        if ($curriculumId === null) {
            return ['profil_lulusan' => 0, 'cpl' => 0, 'cpmk' => 0, 'sub_cpmk' => 0, 'assessment' => 0, 'mapped_cpl' => 0, 'unmapped_sub_cpmk' => 0, 'percentage' => 0.0];
        }

        $profiles = DB::table('obe_profil_lulusan')->where('id_kurikulum', $curriculumId)->whereNull('deleted_at')->where('is_active', true)->count();
        $cpl = DB::table('obe_cpl')->where('id_kurikulum', $curriculumId)->whereNull('deleted_at')->where('is_active', true)->count();
        $cpmkBase = DB::table('obe_cpmk as cpmk')->join('m_kurikulum_matkul as km', 'km.id', '=', 'cpmk.id_kurikulum_matkul')
            ->where('km.id_kurikulum', $curriculumId)->whereNull('km.deleted_at')->whereNull('cpmk.deleted_at')->where('cpmk.is_active', true);
        $cpmk = (clone $cpmkBase)->count('cpmk.id');
        $mappedCpl = (clone $cpmkBase)->join('obe_cpmk_cpl as link', 'link.id_obe_cpmk', '=', 'cpmk.id')
            ->distinct()->count('link.id_obe_cpl');
        $subBase = DB::table('obe_sub_cpmk as sub')
            ->join('obe_cpmk_cpl as link', 'link.id', '=', 'sub.id_obe_cpmk_cpl')
            ->join('obe_cpmk as cpmk', 'cpmk.id', '=', 'link.id_obe_cpmk')
            ->join('m_kurikulum_matkul as km', 'km.id', '=', 'cpmk.id_kurikulum_matkul')
            ->where('km.id_kurikulum', $curriculumId)->whereNull('sub.deleted_at')->where('sub.is_active', true);
        $subCpmk = (clone $subBase)->count('sub.id');
        $mappedSub = (clone $subBase)
            ->join('obe_rps_pertemuan_cpmk as meeting_link', 'meeting_link.id_obe_sub_cpmk', '=', 'sub.id')
            ->join('obe_rps_pertemuan as meeting', 'meeting.id', '=', 'meeting_link.id_obe_rps_pertemuan')
            ->join('obe_rps as rps', 'rps.id', '=', 'meeting.id_obe_rps')
            ->when($periodId !== null, fn (Builder $query): Builder => $query->where('rps.id_tahun_akademik', $periodId))
            ->whereNull('meeting_link.deleted_at')->whereNull('meeting.deleted_at')->whereNull('rps.deleted_at')
            ->distinct()->count('sub.id');
        $assessment = DB::table('obe_assesment_component as assessment')->join('obe_rps as rps', 'rps.id', '=', 'assessment.id_obe_rps')
            ->join('m_kurikulum_matkul as km', 'km.id', '=', 'rps.id_kurikulum_matkul')
            ->where('km.id_kurikulum', $curriculumId)
            ->when($periodId !== null, fn (Builder $query): Builder => $query->where('rps.id_tahun_akademik', $periodId))
            ->whereNull('assessment.deleted_at')->whereNull('rps.deleted_at')->count('assessment.id');

        return [
            'profil_lulusan' => $profiles, 'cpl' => $cpl, 'cpmk' => $cpmk,
            'sub_cpmk' => $subCpmk, 'assessment' => $assessment, 'mapped_cpl' => $mappedCpl,
            'unmapped_sub_cpmk' => max($subCpmk - $mappedSub, 0),
            'percentage' => $this->percentage($mappedSub, $subCpmk),
        ];
    }

    /** @return array{columns: array<int, array<string, mixed>>, rows: array<int, array<string, mixed>>} */
    private function coverage(?int $curriculumId): array
    {
        if ($curriculumId === null) {
            return ['columns' => [], 'rows' => []];
        }

        $columns = DB::table('obe_cpl')->where('id_kurikulum', $curriculumId)->whereNull('deleted_at')->where('is_active', true)
            ->select(['id', 'kode', 'deskripsi'])->orderBy('urutan')->orderBy('id')->get()
            ->map(fn (object $row): array => ['id' => (int) $row->id, 'code' => (string) $row->kode, 'label' => (string) $row->deskripsi])->all();

        $contributions = DB::table('m_kurikulum_matkul as km')
            ->join('m_matkul as course', 'course.id', '=', 'km.id_matkul')
            ->leftJoin('obe_cpmk as cpmk', fn ($join) => $join->on('cpmk.id_kurikulum_matkul', '=', 'km.id')->whereNull('cpmk.deleted_at'))
            ->leftJoin('obe_cpmk_cpl as link', 'link.id_obe_cpmk', '=', 'cpmk.id')
            ->where('km.id_kurikulum', $curriculumId)->whereNull('km.deleted_at')->whereNull('course.deleted_at')
            ->select(['km.id', 'course.kode', 'course.nama_matkul_ind', 'link.id_obe_cpl'])
            ->selectRaw('COALESCE(SUM(link.bobot_kontribusi), 0) AS contribution')
            ->groupBy(['km.id', 'course.kode', 'course.nama_matkul_ind', 'link.id_obe_cpl'])
            ->orderBy('course.kode')->get()->groupBy('id');

        $rows = $contributions->map(function (Collection $items) use ($columns): array {
            $first = $items->first();
            $byCpl = $items->keyBy(fn (object $row): string => (string) $row->id_obe_cpl);

            return [
                'id_kurikulum_matkul' => (int) $first->id,
                'course_code' => (string) ($first->kode ?? '-'),
                'course_name' => (string) ($first->nama_matkul_ind ?? '-'),
                'values' => array_map(fn (array $column): float => round((float) ($byCpl->get((string) $column['id'])?->contribution ?? 0), 2), $columns),
            ];
        })->values()->all();

        return ['columns' => $columns, 'rows' => $rows];
    }

    private function curriculumCourses(?int $curriculumId): Builder
    {
        return DB::table('m_kurikulum_matkul')->where('id_kurikulum', $curriculumId ?? 0)->whereNull('deleted_at');
    }

    /** @return Collection<int, array<string, mixed>> */
    private function courseReadiness(?int $curriculumId, ?int $periodId): Collection
    {
        if ($curriculumId === null) {
            return collect();
        }

        $latestRps = DB::table('obe_rps')->selectRaw('MAX(id) AS id, id_kurikulum_matkul')
            ->whereNull('deleted_at')->when($periodId !== null, fn (Builder $query): Builder => $query->where('id_tahun_akademik', $periodId))
            ->groupBy('id_kurikulum_matkul');
        $meetingCount = DB::table('obe_rps_pertemuan')->selectRaw('id_obe_rps, COUNT(*) AS meeting_count')
            ->whereNull('deleted_at')->groupBy('id_obe_rps');
        $assessmentWeight = DB::table('obe_assesment_component')->selectRaw('id_obe_rps, COALESCE(SUM(bobot_nilai_akhir), 0) AS assessment_weight')
            ->whereNull('deleted_at')->groupBy('id_obe_rps');

        return DB::table('m_kurikulum_matkul as km')
            ->join('m_matkul as course', 'course.id', '=', 'km.id_matkul')
            ->leftJoinSub($latestRps, 'latest_rps', 'latest_rps.id_kurikulum_matkul', '=', 'km.id')
            ->leftJoin('obe_rps as rps', 'rps.id', '=', 'latest_rps.id')
            ->leftJoinSub($meetingCount, 'meetings', 'meetings.id_obe_rps', '=', 'rps.id')
            ->leftJoinSub($assessmentWeight, 'assessments', 'assessments.id_obe_rps', '=', 'rps.id')
            ->leftJoin('dosen_staff as lecturer', 'lecturer.id', '=', 'rps.id_dosen_staff_penyusun')
            ->leftJoin('hr_biodata as lecturer_profile', 'lecturer_profile.id', '=', 'lecturer.id_hr_biodata')
            ->where('km.id_kurikulum', $curriculumId)->whereNull('km.deleted_at')->whereNull('course.deleted_at')
            ->select(['km.id as id_kurikulum_matkul', 'course.kode as course_code', 'course.nama_matkul_ind as course_name', 'rps.id as id_rps', 'rps.status', 'rps.versi', 'lecturer_profile.nama_lengkap as owner'])
            ->selectRaw('COALESCE(meetings.meeting_count, 0) AS meeting_count')
            ->selectRaw('COALESCE(assessments.assessment_weight, 0) AS assessment_weight')
            ->orderByRaw('CASE WHEN rps.id IS NULL THEN 0 ELSE 1 END ASC')->orderBy('course.kode')->get()
            ->map(function (object $row): array {
                $meetings = (int) $row->meeting_count;
                $weight = round((float) $row->assessment_weight, 2);
                $status = strtolower((string) ($row->status ?? 'missing'));
                $score = ($row->id_rps === null ? 0 : 25)
                    + ($status === 'approved' ? 25 : 0)
                    + (int) round(min($meetings / self::EXPECTED_MEETINGS, 1) * 25)
                    + (int) round(min($weight / 100, 1) * 25);

                return [
                    'id_kurikulum_matkul' => (int) $row->id_kurikulum_matkul,
                    'id_rps' => $row->id_rps === null ? null : (int) $row->id_rps,
                    'course_code' => (string) ($row->course_code ?? '-'),
                    'course_name' => (string) ($row->course_name ?? '-'),
                    'owner' => $row->owner === null ? null : (string) $row->owner,
                    'meetings_completed' => $meetings,
                    'meetings_expected' => self::EXPECTED_MEETINGS,
                    'assessment_weight' => $weight,
                    'status' => $status,
                    'version' => $row->versi === null ? null : (string) $row->versi,
                    'readiness_score' => min($score, 100),
                ];
            });
    }

    /** @return array<string, int> */
    private function statusBreakdown(?int $curriculumId, ?int $periodId): array
    {
        $result = ['approved' => 0, 'submitted' => 0, 'draft' => 0, 'rejected' => 0, 'missing' => 0];
        if ($curriculumId === null) {
            return $result;
        }

        $latestRps = DB::table('obe_rps')->selectRaw('MAX(id) AS id, id_kurikulum_matkul')
            ->whereNull('deleted_at')
            ->when($periodId !== null, fn (Builder $query): Builder => $query->where('id_tahun_akademik', $periodId))
            ->groupBy('id_kurikulum_matkul');
        $rows = DB::table('m_kurikulum_matkul as km')
            ->leftJoinSub($latestRps, 'latest_rps', 'latest_rps.id_kurikulum_matkul', '=', 'km.id')
            ->leftJoin('obe_rps as rps', 'rps.id', '=', 'latest_rps.id')
            ->where('km.id_kurikulum', $curriculumId)->whereNull('km.deleted_at')
            ->selectRaw("COALESCE(LOWER(rps.status), 'missing') AS status, COUNT(DISTINCT km.id) AS total")
            ->groupByRaw("COALESCE(LOWER(rps.status), 'missing')")->get();
        foreach ($rows as $row) {
            $key = array_key_exists((string) $row->status, $result) ? (string) $row->status : 'draft';
            $result[$key] += (int) $row->total;
        }

        return $result;
    }

    /** @param array<string, int|float> $alignment @param Collection<int, array<string, mixed>> $courses @return array<int, array<string, mixed>> */
    private function issues(?int $curriculumId, ?int $periodId, array $alignment, Collection $courses): array
    {
        $oldVersions = $curriculumId === null ? 0 : DB::table('m_kurikulum_matkul as km')
            ->where('km.id_kurikulum', $curriculumId)->whereNull('km.deleted_at')
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('obe_rps as old_rps')->whereColumn('old_rps.id_kurikulum_matkul', 'km.id')->whereNull('old_rps.deleted_at')->when($periodId !== null, fn (Builder $nested): Builder => $nested->where('old_rps.id_tahun_akademik', '<>', $periodId)))
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('obe_rps as current_rps')->whereColumn('current_rps.id_kurikulum_matkul', 'km.id')->whereNull('current_rps.deleted_at')->when($periodId !== null, fn (Builder $nested): Builder => $nested->where('current_rps.id_tahun_akademik', $periodId)))
            ->count();

        return [
            ['key' => 'assessment_weight', 'severity' => 'danger', 'count' => $courses->filter(fn (array $row): bool => $row['id_rps'] !== null && abs((float) $row['assessment_weight'] - 100) > 0.01)->count(), 'title' => 'RPS dengan bobot asesmen belum 100%', 'detail' => 'Lengkapi komponen dan bobot asesmen agar dapat divalidasi konsisten.'],
            ['key' => 'sub_cpmk', 'severity' => 'warning', 'count' => (int) $alignment['unmapped_sub_cpmk'], 'title' => 'Sub-CPMK belum terhubung ke pertemuan', 'detail' => 'Prioritaskan pemetaan pada RPS periode yang dipilih.'],
            ['key' => 'old_version', 'severity' => 'info', 'count' => $oldVersions, 'title' => 'Mata kuliah masih memakai RPS periode sebelumnya', 'detail' => 'Duplikasi dan review RPS sebelum digunakan pada periode aktif.'],
        ];
    }

    private function percentage(int|float $value, int|float $total): float
    {
        return $total <= 0 ? 0.0 : round(min(max(($value / $total) * 100, 0), 100), 1);
    }
}
