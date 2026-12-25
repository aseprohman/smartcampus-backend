<?php

namespace App\Modules\Akademik\Application\Queries\SelfService;

use Illuminate\Support\Facades\DB;

final class GetLecturerTeachingHistoryQuery
{
    /** @return array<string, mixed> */
    public function execute(int $lecturerId, ?int $academicPeriodId = null, ?int $studyProgramId = null, ?string $search = null): array
    {
        $studentCounts = DB::table('krs_mahasiswa_matkul')
            ->selectRaw('id_jadwal_kelas_matkul, COUNT(*) as student_count')
            ->whereNull('deleted_at')
            ->groupBy('id_jadwal_kelas_matkul');

        $records = DB::table('dosen_mengajar as dm')
            ->leftJoin('m_tahun_akademik as ta', 'ta.id', '=', 'dm.id_tahun_akademik')
            ->leftJoin('m_matkul as mk', 'mk.id', '=', 'dm.id_matkul')
            ->leftJoin('jadwal_kelas_matkul as jkm', 'jkm.id', '=', 'dm.id_jadwal_kelas_matkul')
            ->leftJoin('m_prodi as prodi', 'prodi.id', '=', 'jkm.id_prodi')
            ->leftJoinSub($studentCounts, 'students', 'students.id_jadwal_kelas_matkul', '=', 'dm.id_jadwal_kelas_matkul')
            ->where('dm.id_dosen', $lecturerId)
            ->whereNull('dm.deleted_at')
            ->when($academicPeriodId !== null, static fn ($query) => $query->where('dm.id_tahun_akademik', $academicPeriodId))
            ->when($studyProgramId !== null, static fn ($query) => $query->where('jkm.id_prodi', $studyProgramId))
            ->when($search !== null && $search !== '', static function ($query) use ($search): void {
                $query->where(static function ($nested) use ($search): void {
                    $term = '%'.mb_strtolower($search).'%';
                    $nested->whereRaw('LOWER(mk.nama_matkul_ind) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(mk.kode) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(dm.nama_kelas) LIKE ?', [$term]);
                });
            })
            ->select([
                'dm.id', 'dm.rencana_pertemuan', 'dm.realisasi_pertemuan', 'dm.nama_kelas',
                'ta.id as semester_id', 'ta.tahun_1', 'ta.tahun_2', 'ta.jenis as semester_type',
                'mk.kode as course_code', 'mk.nama_matkul_ind as course_name', 'mk.sks_teori', 'mk.sks_praktikum',
                'prodi.id as study_program_id', 'prodi.prodi as study_program', 'jkm.kelas as schedule_class_name',
                DB::raw('COALESCE(students.student_count, 0) as student_count'),
            ])
            ->orderByDesc('ta.tahun_1')
            ->orderByDesc('ta.id')
            ->orderBy('dm.nama_kelas')
            ->get()
            ->map(static function (object $record): array {
                $planned = (int) ($record->rencana_pertemuan ?? 0);
                $completed = (int) ($record->realisasi_pertemuan ?? 0);
                $credits = (int) (($record->sks_teori ?? 0) + ($record->sks_praktikum ?? 0));

                return [
                    'id' => (int) $record->id,
                    'semester_id' => (int) $record->semester_id,
                    'semester' => trim(sprintf('%s/%s %s', $record->tahun_1, $record->tahun_2, $record->semester_type)),
                    'course_code' => $record->course_code,
                    'course_name' => $record->course_name,
                    'credits' => $credits,
                    'class_name' => $record->nama_kelas ?? $record->schedule_class_name,
                    'study_program_id' => $record->study_program_id === null ? null : (int) $record->study_program_id,
                    'study_program' => $record->study_program,
                    'student_count' => (int) $record->student_count,
                    'planned_meetings' => $planned,
                    'completed_meetings' => $completed,
                    'completion_percentage' => $planned > 0 ? min(100, (int) round(($completed / $planned) * 100)) : 0,
                ];
            })->values();

        $semesters = $records->map(fn (array $item): array => ['id' => $item['semester_id'], 'label' => $item['semester']])->unique('id')->values();
        $studyPrograms = $records->filter(fn (array $item): bool => $item['study_program_id'] !== null)->map(fn (array $item): array => ['id' => $item['study_program_id'], 'label' => $item['study_program']])->unique('id')->values();
        $groups = $records->groupBy('semester_id')->map(static function ($items): array {
            $first = $items->first();
            return ['semester_id' => $first['semester_id'], 'semester' => $first['semester'], 'classes' => $items->count(), 'credits' => $items->sum('credits'), 'records' => $items->values()->all()];
        })->values()->all();

        return [
            'summary' => [
                'semesters' => $semesters->count(),
                'classes' => $records->count(),
                'students' => $records->sum('student_count'),
                'credits' => $records->sum('credits'),
                'planned_meetings' => $records->sum('planned_meetings'),
                'completed_meetings' => $records->sum('completed_meetings'),
            ],
            'filters' => ['semesters' => $semesters->all(), 'study_programs' => $studyPrograms->all()],
            'groups' => $groups,
        ];
    }
}
