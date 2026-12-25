<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class GetPenilaianDashboardOverviewQuery
{
    /**
     * @param array{
     *     id_tahun_akademik?: int|null,
     *     id_prodi?: int|null,
     *     trend_limit?: int,
     *     risk_limit?: int
     * } $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters = []): array
    {
        $periodId = $this->resolveEffectiveAcademicPeriodId(
            $filters['id_tahun_akademik'] ?? null,
        );
        $resolvedFilters = [
            ...$filters,
            'id_tahun_akademik' => $periodId,
        ];

        return [
            'as_of' => now()->toIso8601String(),
            'effective_filters' => [
                'id_tahun_akademik' => $periodId,
                'id_prodi' => $filters['id_prodi'] ?? null,
            ],
            'filter_options' => $this->filterOptions(),
            'kpis' => $this->kpis($resolvedFilters),
            'completion_by_program' => $this->completionByProgram($resolvedFilters),
            'completion_buckets' => $this->completionBuckets($resolvedFilters),
            'grade_distribution' => $this->gradeDistribution($resolvedFilters),
            'ipk_trend' => $this->ipkTrend($resolvedFilters),
            'cohort_ipk' => $this->cohortIpk($resolvedFilters),
            'outcome_attainment' => $this->outcomeAttainment($resolvedFilters),
            'risk_classes' => $this->riskClasses($resolvedFilters),
            'conversion_summary' => $this->conversionSummary($resolvedFilters),
        ];
    }

    /**
     * Return only the data required by a dashboard widget.
     *
     * The full execute() response is intentionally kept for backward compatibility
     * with the dedicated Penilaian dashboard.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function executeSection(string $section, array $filters = []): array
    {
        $periodId = $this->resolveEffectiveAcademicPeriodId(
            $filters['id_tahun_akademik'] ?? null,
        );
        $resolvedFilters = [
            ...$filters,
            'id_tahun_akademik' => $periodId,
        ];
        $response = [
            'as_of' => now()->toIso8601String(),
            'effective_filters' => [
                'id_tahun_akademik' => $periodId,
                'id_prodi' => $filters['id_prodi'] ?? null,
            ],
        ];

        return match ($section) {
            'metadata' => [...$response, 'filter_options' => $this->filterOptions()],
            'kpis' => [...$response, 'kpis' => $this->kpis($resolvedFilters)],
            'completion-by-program' => [
                ...$response,
                'completion_by_program' => $this->completionByProgram($resolvedFilters),
            ],
            'grade-distribution' => [
                ...$response,
                'grade_distribution' => $this->gradeDistribution($resolvedFilters),
            ],
        };
    }

    private function resolveEffectiveAcademicPeriodId(?int $requestedPeriodId): ?int
    {
        if ($requestedPeriodId !== null) {
            return $requestedPeriodId;
        }

        $activeId = DB::table('m_tahun_akademik')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->value('id');

        if ($activeId !== null) {
            return (int) $activeId;
        }

        $latestId = DB::table('vw_summary_kelas_penilaian')->max('id_tahun_akademik');

        return $latestId === null ? null : (int) $latestId;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function filterOptions(): array
    {
        $periods = DB::table('m_tahun_akademik as period')
            ->select(['period.id', 'period.tahun_1', 'period.tahun_2', 'period.jenis', 'period.is_active'])
            ->whereNull('period.deleted_at')
            ->whereExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('vw_summary_kelas_penilaian as summary')
                    ->whereColumn('summary.id_tahun_akademik', 'period.id');
            })
            ->orderByDesc('period.id')
            ->limit(12)
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'label' => trim(sprintf(
                    '%s/%s %s',
                    (string) $row->tahun_1,
                    (string) $row->tahun_2,
                    (string) $row->jenis,
                )),
                'is_active' => (bool) $row->is_active,
            ])
            ->values()
            ->all();

        $programs = DB::table('vw_summary_kelas_penilaian')
            ->select(['id_prodi as id', 'prodi as label'])
            ->whereNotNull('id_prodi')
            ->whereNotNull('prodi')
            ->distinct()
            ->orderBy('prodi')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'label' => (string) $row->label,
            ])
            ->all();

        return [
            'academic_periods' => $periods,
            'study_programs' => $programs,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int|float>
     */
    private function kpis(array $filters): array
    {
        $classRow = $this->summaryBase($filters)
            ->selectRaw('COUNT(*) AS total_kelas')
            ->selectRaw('COALESCE(SUM(jumlah_mahasiswa), 0) AS peserta_kelas')
            ->selectRaw('COALESCE(SUM(jumlah_sudah_dinilai), 0) AS sudah_dinilai')
            ->selectRaw('COALESCE(SUM(jumlah_belum_dinilai), 0) AS belum_dinilai')
            ->first();

        $gradeRow = $this->gradeBase($filters)
            ->selectRaw('COUNT(*) AS nilai_records')
            ->selectRaw('COALESCE(AVG(grade.nilai), 0) AS average_score')
            ->selectRaw('COUNT(*) FILTER (WHERE grade.is_lulus = true) AS passed')
            ->selectRaw('COUNT(*) FILTER (WHERE grade.is_publish = true) AS published')
            ->selectRaw('COUNT(*) FILTER (WHERE grade.is_final = true) AS finalized')
            ->first();

        $outcomeRow = $this->outcomeBase($filters)
            ->selectRaw('COUNT(*) AS outcome_records')
            ->selectRaw('COALESCE(AVG(score.nilai), 0) AS outcome_average')
            ->selectRaw('COUNT(*) FILTER (WHERE score.is_final = true) AS outcome_finalized')
            ->first();

        $conversionRow = $this->conversionBase($filters)
            ->selectRaw('COUNT(DISTINCT conversion.id) AS conversions')
            ->selectRaw('COUNT(detail.id) AS converted_courses')
            ->first();

        $participants = (int) ($classRow?->peserta_kelas ?? 0);
        $graded = (int) ($classRow?->sudah_dinilai ?? 0);
        $gradeRecords = (int) ($gradeRow?->nilai_records ?? 0);
        $outcomeRecords = (int) ($outcomeRow?->outcome_records ?? 0);

        return [
            'total_kelas' => (int) ($classRow?->total_kelas ?? 0),
            'peserta_kelas' => $participants,
            'sudah_dinilai' => $graded,
            'belum_dinilai' => (int) ($classRow?->belum_dinilai ?? 0),
            'completion_rate' => $this->percentage($graded, $participants),
            'average_score' => $this->number($gradeRow?->average_score),
            'pass_rate' => $this->percentage((int) ($gradeRow?->passed ?? 0), $gradeRecords),
            'publish_rate' => $this->percentage((int) ($gradeRow?->published ?? 0), $gradeRecords),
            'final_rate' => $this->percentage((int) ($gradeRow?->finalized ?? 0), $gradeRecords),
            'outcome_average' => $this->number($outcomeRow?->outcome_average),
            'outcome_final_rate' => $this->percentage(
                (int) ($outcomeRow?->outcome_finalized ?? 0),
                $outcomeRecords,
            ),
            'conversions' => (int) ($conversionRow?->conversions ?? 0),
            'converted_courses' => (int) ($conversionRow?->converted_courses ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, int|float|string|null>>
     */
    private function completionByProgram(array $filters): array
    {
        return $this->summaryBase($filters)
            ->select(['id_prodi', 'kode_prodi', 'prodi'])
            ->selectRaw('COUNT(*) AS total_kelas')
            ->selectRaw('COALESCE(SUM(jumlah_mahasiswa), 0) AS peserta')
            ->selectRaw('COALESCE(SUM(jumlah_sudah_dinilai), 0) AS sudah_dinilai')
            ->selectRaw('COALESCE(SUM(jumlah_belum_dinilai), 0) AS belum_dinilai')
            ->groupBy(['id_prodi', 'kode_prodi', 'prodi'])
            ->orderByDesc('peserta')
            ->limit(15)
            ->get()
            ->map(fn (object $row): array => [
                'id_prodi' => $row->id_prodi === null ? null : (int) $row->id_prodi,
                'kode_prodi' => (string) ($row->kode_prodi ?? ''),
                'prodi' => (string) ($row->prodi ?? 'Tanpa program studi'),
                'total_kelas' => (int) $row->total_kelas,
                'peserta' => (int) $row->peserta,
                'sudah_dinilai' => (int) $row->sudah_dinilai,
                'belum_dinilai' => (int) $row->belum_dinilai,
                'completion_rate' => $this->percentage(
                    (int) $row->sudah_dinilai,
                    (int) $row->peserta,
                ),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array{bucket: string, classes: int}>
     */
    private function completionBuckets(array $filters): array
    {
        $expression = <<<'SQL'
CASE
    WHEN persentase_sudah_dinilai >= 100 THEN 'Selesai'
    WHEN persentase_sudah_dinilai >= 80 THEN '80–99%'
    WHEN persentase_sudah_dinilai >= 50 THEN '50–79%'
    WHEN persentase_sudah_dinilai > 0 THEN '1–49%'
    ELSE 'Belum dimulai'
END
SQL;

        $counts = $this->summaryBase($filters)
            ->selectRaw($expression.' AS bucket')
            ->selectRaw('COUNT(*) AS classes')
            ->groupByRaw($expression)
            ->pluck('classes', 'bucket');

        return collect(['Belum dimulai', '1–49%', '50–79%', '80–99%', 'Selesai'])
            ->map(fn (string $bucket): array => [
                'bucket' => $bucket,
                'classes' => (int) ($counts[$bucket] ?? 0),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array{grade: string, total: int}>
     */
    private function gradeDistribution(array $filters): array
    {
        return $this->gradeBase($filters)
            ->selectRaw("COALESCE(NULLIF(TRIM(grade), ''), 'Belum ada grade') AS grade_label")
            ->selectRaw('COUNT(*) AS total')
            ->groupByRaw("COALESCE(NULLIF(TRIM(grade), ''), 'Belum ada grade')")
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => [
                'grade' => (string) $row->grade_label,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, int|float|string>>
     */
    private function ipkTrend(array $filters): array
    {
        $query = DB::table('vw_ipk_historis_mahasiswa')
            ->select(['id_tahun_akademik', 'tahun_akademik'])
            ->selectRaw('COUNT(DISTINCT id_mahasiswa) AS mahasiswa')
            ->selectRaw('COALESCE(AVG(ipk), 0) AS average_ipk')
            ->groupBy(['id_tahun_akademik', 'tahun_akademik'])
            ->orderByDesc('id_tahun_akademik')
            ->limit((int) ($filters['trend_limit'] ?? 8));

        if (($filters['id_prodi'] ?? null) !== null) {
            $query->where('id_prodi', (int) $filters['id_prodi']);
        }

        return $query->get()
            ->reverse()
            ->values()
            ->map(fn (object $row): array => [
                'id_tahun_akademik' => (int) $row->id_tahun_akademik,
                'periode' => (string) $row->tahun_akademik,
                'mahasiswa' => (int) $row->mahasiswa,
                'average_ipk' => $this->number($row->average_ipk),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, int|float|string>>
     */
    private function cohortIpk(array $filters): array
    {
        $query = DB::table('vw_ipk_historis_mahasiswa')
            ->select(['tahun_angkatan', 'angkatan'])
            ->selectRaw('COUNT(DISTINCT id_mahasiswa) AS mahasiswa')
            ->selectRaw('COALESCE(AVG(ipk), 0) AS average_ipk')
            ->whereNotNull('tahun_angkatan')
            ->groupBy(['tahun_angkatan', 'angkatan'])
            ->orderBy('tahun_angkatan');

        $this->applyDashboardFilters($query, $filters, includePeriod: true);

        return $query->get()
            ->map(fn (object $row): array => [
                'tahun_angkatan' => (int) $row->tahun_angkatan,
                'angkatan' => (string) ($row->angkatan ?? $row->tahun_angkatan),
                'mahasiswa' => (int) $row->mahasiswa,
                'average_ipk' => $this->number($row->average_ipk),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, int|float|string>>
     */
    private function outcomeAttainment(array $filters): array
    {
        return $this->outcomeBase($filters)
            ->join('obe_cpmk_cpl as map', 'map.id', '=', 'score.id_obe_cpmk_cpl')
            ->join('obe_cpl as cpl', 'cpl.id', '=', 'map.id_obe_cpl')
            ->whereNull('cpl.deleted_at')
            ->select(['cpl.id', 'cpl.kode', 'cpl.deskripsi'])
            ->selectRaw('COUNT(*) AS assessments')
            ->selectRaw('COALESCE(AVG(score.nilai), 0) AS average_score')
            ->groupBy(['cpl.id', 'cpl.kode', 'cpl.deskripsi', 'cpl.urutan'])
            ->orderBy('cpl.urutan')
            ->limit(12)
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) ($row->kode ?? 'CPL'),
                'description' => (string) ($row->deskripsi ?? ''),
                'assessments' => (int) $row->assessments,
                'average_score' => $this->number($row->average_score),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, int|float|string|null>>
     */
    private function riskClasses(array $filters): array
    {
        return $this->summaryBase($filters)
            ->where('jumlah_belum_dinilai', '>', 0)
            ->select([
                'id_jadwal_kelas_matkul',
                'id_prodi',
                'prodi',
                'kode_matkul',
                'nama_matkul',
                'kelas',
                'jumlah_mahasiswa',
                'jumlah_belum_dinilai',
                'persentase_sudah_dinilai',
            ])
            ->orderByDesc('jumlah_belum_dinilai')
            ->orderBy('persentase_sudah_dinilai')
            ->limit((int) ($filters['risk_limit'] ?? 12))
            ->get()
            ->map(fn (object $row): array => [
                'id_jadwal_kelas_matkul' => (int) $row->id_jadwal_kelas_matkul,
                'id_prodi' => $row->id_prodi === null ? null : (int) $row->id_prodi,
                'prodi' => (string) ($row->prodi ?? ''),
                'course_code' => (string) ($row->kode_matkul ?? ''),
                'course_name' => (string) ($row->nama_matkul ?? ''),
                'class_name' => (string) ($row->kelas ?? ''),
                'students' => (int) $row->jumlah_mahasiswa,
                'ungraded' => (int) $row->jumlah_belum_dinilai,
                'completion_rate' => $this->number($row->persentase_sudah_dinilai),
            ])
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int|float>
     */
    private function conversionSummary(array $filters): array
    {
        $row = $this->conversionBase($filters)
            ->selectRaw('COUNT(DISTINCT conversion.id) AS students')
            ->selectRaw('COUNT(detail.id) AS courses')
            ->selectRaw('COALESCE(SUM(detail.sks), 0) AS recognized_credits')
            ->selectRaw('COUNT(DISTINCT conversion.id_pt_asal) AS source_institutions')
            ->first();

        return [
            'students' => (int) ($row?->students ?? 0),
            'courses' => (int) ($row?->courses ?? 0),
            'recognized_credits' => (int) ($row?->recognized_credits ?? 0),
            'source_institutions' => (int) ($row?->source_institutions ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function summaryBase(array $filters): Builder
    {
        $query = DB::table('vw_summary_kelas_penilaian');
        $this->applyDashboardFilters($query, $filters, includePeriod: true);

        return $query;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function gradeBase(array $filters): Builder
    {
        $query = DB::table('mahasiswa_nilai_matkul as grade')
            ->join('mahasiswa as student', 'student.id', '=', 'grade.id_mahasiswa')
            ->whereNull('grade.deleted_at')
            ->whereNull('student.deleted_at');

        if (($filters['id_tahun_akademik'] ?? null) !== null) {
            $query->where('grade.id_tahun_akademik', (int) $filters['id_tahun_akademik']);
        }
        if (($filters['id_prodi'] ?? null) !== null) {
            $query->where('student.id_prodi', (int) $filters['id_prodi']);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function outcomeBase(array $filters): Builder
    {
        $query = DB::table('mahasiswa_nilai_cpmk_cpl as score')
            ->join('mahasiswa as student', 'student.id', '=', 'score.id_mahasiswa')
            ->whereNull('score.deleted_at')
            ->whereNull('student.deleted_at');

        if (($filters['id_tahun_akademik'] ?? null) !== null) {
            $query->where('score.id_tahun_akademik', (int) $filters['id_tahun_akademik']);
        }
        if (($filters['id_prodi'] ?? null) !== null) {
            $query->where('student.id_prodi', (int) $filters['id_prodi']);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function conversionBase(array $filters): Builder
    {
        $query = DB::table('mahasiswa_konversi as conversion')
            ->join('mahasiswa as student', 'student.id', '=', 'conversion.id_mahasiswa')
            ->leftJoin(
                'mahasiswa_konversi_nilai as detail',
                function ($join): void {
                    $join->on('detail.id_mahasiswa_konversi', '=', 'conversion.id')
                        ->whereNull('detail.deleted_at');
                },
            )
            ->whereNull('conversion.deleted_at')
            ->whereNull('student.deleted_at');

        if (($filters['id_tahun_akademik'] ?? null) !== null) {
            $query->where('conversion.id_tahun_akademik', (int) $filters['id_tahun_akademik']);
        }
        if (($filters['id_prodi'] ?? null) !== null) {
            $query->where('student.id_prodi', (int) $filters['id_prodi']);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyDashboardFilters(
        Builder $query,
        array $filters,
        bool $includePeriod,
    ): void {
        if ($includePeriod && ($filters['id_tahun_akademik'] ?? null) !== null) {
            $query->where('id_tahun_akademik', (int) $filters['id_tahun_akademik']);
        }
        if (($filters['id_prodi'] ?? null) !== null) {
            $query->where('id_prodi', (int) $filters['id_prodi']);
        }
    }

    private function number(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }

    private function percentage(int|float $value, int|float $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($value / $total) * 100, 2);
    }
}
