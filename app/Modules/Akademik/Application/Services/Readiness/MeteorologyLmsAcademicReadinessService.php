<?php

namespace App\Modules\Akademik\Application\Services\Readiness;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class MeteorologyLmsAcademicReadinessService
{
    private const CURRICULUM_ID = 84;

    private const ACADEMIC_PERIOD_ID = 55;

    private const STUDY_PROGRAM_ID = 28;

    private const EXPECTED_CURRICULUM_NAME = 'Kurikulum 2024 Program Studi Meteorologi';

    private const PERIOD_START = '2026-08-01';

    private const PERIOD_END = '2027-02-28';

    private const MIDTERM_METHOD_ID = 1;

    private const FINAL_METHOD_ID = 2;

    /**
     * @return array<string, mixed>
     */
    public function prepare(bool $dryRun = false): array
    {
        $context = $this->context();

        if ($dryRun) {
            return $this->preview($context);
        }

        return DB::transaction(function () use ($context): array {
            $result = $this->emptyResult();

            $this->prepareAcademicPeriod($result);
            $this->prepareSchedules($context['schedules'], $result);
            $studentAssignments = $this->prepareClassesAndStudents(
                $context['programs'],
                $context['schedules'],
                $result,
            );
            $this->prepareStudyPlans($studentAssignments, $context['schedules'], $result);
            $this->prepareCoursePlans($context['scheduled_courses'], $result);

            return [
                ...$result,
                'dry_run' => false,
                'curriculum_id' => self::CURRICULUM_ID,
                'academic_period_id' => self::ACADEMIC_PERIOD_ID,
            ];
        }, 3);
    }

    /**
     * @return array{programs: Collection<int, object>, schedules: Collection<int, object>, scheduled_courses: Collection<int, object>}
     */
    private function context(): array
    {
        $curriculum = DB::table('m_kurikulum')
            ->where('id', self::CURRICULUM_ID)
            ->whereNull('deleted_at')
            ->first();

        if ($curriculum === null
            || (int) $curriculum->id_prodi !== self::STUDY_PROGRAM_ID
            || $curriculum->kurikulum !== self::EXPECTED_CURRICULUM_NAME) {
            throw new RuntimeException('Kurikulum Meteorologi target tidak ditemukan atau identitasnya berubah.');
        }

        $period = DB::table('m_tahun_akademik')
            ->where('id', self::ACADEMIC_PERIOD_ID)
            ->whereNull('deleted_at')
            ->first();

        if ($period === null
            || (int) $period->tahun_1 !== 2026
            || (int) $period->tahun_2 !== 2027
            || strtoupper((string) $period->jenis) !== 'GANJIL') {
            throw new RuntimeException('Periode akademik 55 bukan 2026/2027 GANJIL.');
        }

        foreach ([self::MIDTERM_METHOD_ID => 'UTS', self::FINAL_METHOD_ID => 'UAS'] as $id => $method) {
            $exists = DB::table('obe_metode_assesment')
                ->where('id', $id)
                ->where('metode', $method)
                ->whereNull('deleted_at')
                ->exists();

            if (! $exists) {
                throw new RuntimeException("Metode asesmen {$method} (ID {$id}) tidak tersedia.");
            }
        }

        $schedules = DB::table('jadwal_kelas_matkul as j')
            ->join('program_kuliah as pk', 'pk.id', '=', 'j.id_program_kuliah')
            ->join('m_kurikulum_matkul as km', function ($join): void {
                $join->on('km.id_matkul', '=', 'j.id_matkul')
                    ->where('km.id_kurikulum', self::CURRICULUM_ID)
                    ->whereNull('km.deleted_at');
            })
            ->join('m_matkul as mk', 'mk.id', '=', 'j.id_matkul')
            ->where('pk.id_kurikulum', self::CURRICULUM_ID)
            ->where('j.id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
            ->whereNull('j.deleted_at')
            ->whereNull('pk.deleted_at')
            ->whereNotNull('j.kelas')
            ->orderBy('j.id_program_kuliah')
            ->orderBy('j.kelas')
            ->orderBy('mk.kode')
            ->get([
                'j.id',
                'j.id_program_kuliah',
                'j.id_matkul',
                'j.kelas',
                'j.sks',
                'km.id as id_kurikulum_matkul',
                'mk.kode',
                'mk.nama_matkul_ind',
                'mk.jml_pertemuan',
            ]);

        if ($schedules->count() !== 182) {
            throw new RuntimeException("Jumlah jadwal target berubah; diharapkan 182, ditemukan {$schedules->count()}.");
        }

        $programs = DB::table('program_kuliah')
            ->where('id_kurikulum', self::CURRICULUM_ID)
            ->whereIn('id', $schedules->pluck('id_program_kuliah')->unique()->values())
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'id_prodi', 'id_prodi_kelas', 'id_tahun_akademik']);

        if ($programs->count() !== 6) {
            throw new RuntimeException("Jumlah program kuliah target berubah; diharapkan 6, ditemukan {$programs->count()}.");
        }

        $scheduledCourses = $schedules
            ->unique('id_kurikulum_matkul')
            ->sortBy('kode')
            ->values();

        if ($scheduledCourses->count() !== 19) {
            throw new RuntimeException("Jumlah mata kuliah terjadwal berubah; diharapkan 19, ditemukan {$scheduledCourses->count()}.");
        }

        return [
            'programs' => $programs,
            'schedules' => $schedules,
            'scheduled_courses' => $scheduledCourses,
        ];
    }

    /**
     * @param  array{programs: Collection<int, object>, schedules: Collection<int, object>, scheduled_courses: Collection<int, object>}  $context
     * @return array<string, mixed>
     */
    private function preview(array $context): array
    {
        $studentCount = DB::table('mahasiswa')
            ->whereIn('id_program_kuliah', $context['programs']->pluck('id'))
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->count();

        $classCount = $context['schedules']
            ->map(fn (object $schedule): string => $schedule->id_program_kuliah.'|'.$schedule->kelas)
            ->unique()
            ->count();

        $contractCount = 0;
        foreach ($context['programs'] as $program) {
            $students = DB::table('mahasiswa')
                ->where('id_program_kuliah', $program->id)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->count();
            $courseCount = $context['schedules']
                ->where('id_program_kuliah', $program->id)
                ->unique('id_matkul')
                ->count();
            $contractCount += $students * $courseCount;
        }

        $cpmkLinkCount = DB::table('obe_cpmk_cpl as cc')
            ->join('obe_cpmk as c', 'c.id', '=', 'cc.id_obe_cpmk')
            ->whereIn('c.id_kurikulum_matkul', $context['scheduled_courses']->pluck('id_kurikulum_matkul'))
            ->whereNull('c.deleted_at')
            ->count();

        return [
            'dry_run' => true,
            'curriculum_id' => self::CURRICULUM_ID,
            'academic_period_id' => self::ACADEMIC_PERIOD_ID,
            'period_start' => self::PERIOD_START,
            'period_end' => self::PERIOD_END,
            'programs' => $context['programs']->count(),
            'schedules' => $context['schedules']->count(),
            'classes' => $classCount,
            'students' => $studentCount,
            'study_plans' => $studentCount,
            'course_contracts' => $contractCount,
            'course_plans' => $context['scheduled_courses']->count(),
            'course_plan_meetings' => $context['scheduled_courses']->count() * 16,
            'assessment_components' => $context['scheduled_courses']->count() * 2,
            'meeting_outcome_links' => ($context['scheduled_courses']->count() * 14) + ($cpmkLinkCount * 2),
        ];
    }

    /** @param array<string, int> $result */
    private function prepareAcademicPeriod(array &$result): void
    {
        DB::table('m_tahun_akademik')
            ->where('is_active', true)
            ->where('id', '<>', self::ACADEMIC_PERIOD_ID)
            ->update(['is_active' => false, 'updated_at' => now()]);

        $result['periods_updated'] += DB::table('m_tahun_akademik')
            ->where('id', self::ACADEMIC_PERIOD_ID)
            ->update([
                'start_date' => self::PERIOD_START,
                'end_date' => self::PERIOD_END,
                'is_active' => true,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  Collection<int, object>  $schedules
     * @param  array<string, int>  $result
     */
    private function prepareSchedules(Collection $schedules, array &$result): void
    {
        $result['schedules_updated'] += DB::table('jadwal_kelas_matkul')
            ->whereIn('id', $schedules->pluck('id'))
            ->update([
                'tgl_mulai' => self::PERIOD_START,
                'tgl_akhir' => self::PERIOD_END,
                'tgl_tutup' => self::PERIOD_END,
                'jml_pertemuan' => 16,
                'is_final' => true,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  Collection<int, object>  $programs
     * @param  Collection<int, object>  $schedules
     * @param  array<string, int>  $result
     * @return array<int, array{student_id: int, program_id: int, class_name: string}>
     */
    private function prepareClassesAndStudents(Collection $programs, Collection $schedules, array &$result): array
    {
        $assignments = [];

        foreach ($programs as $program) {
            $classNames = $schedules
                ->where('id_program_kuliah', $program->id)
                ->pluck('kelas')
                ->unique()
                ->sortBy(fn (string $name): int => (int) preg_replace('/\D+/', '', $name))
                ->values();

            if ($classNames->isEmpty()) {
                throw new RuntimeException("Program {$program->id} tidak memiliki rombel jadwal.");
            }

            $classIds = [];
            foreach ($classNames as $className) {
                $classId = DB::table('mahasiswa_kelas')
                    ->where('id_program_kuliah', $program->id)
                    ->where('kelas', $className)
                    ->whereNull('deleted_at')
                    ->value('id');

                if ($classId === null) {
                    $classId = DB::table('mahasiswa_kelas')->insertGetId([
                        'kelas' => $className,
                        'jumlah' => 0,
                        'id_program_kuliah' => $program->id,
                        'created_at' => now(),
                    ]);
                    $result['classes_created']++;
                }

                $classIds[$className] = (int) $classId;
            }

            $students = DB::table('mahasiswa')
                ->where('id_program_kuliah', $program->id)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['id', 'id_mahasiswa_kelas']);

            $classTotals = array_fill_keys($classNames->all(), 0);
            foreach ($students as $index => $student) {
                $className = (string) $classNames[$index % $classNames->count()];
                $classId = $classIds[$className];

                if ((int) $student->id_mahasiswa_kelas !== $classId) {
                    DB::table('mahasiswa')->where('id', $student->id)->update([
                        'id_mahasiswa_kelas' => $classId,
                        'updated_at' => now(),
                    ]);
                    $result['students_assigned']++;
                }

                $classTotals[$className]++;
                $assignments[] = [
                    'student_id' => (int) $student->id,
                    'program_id' => (int) $program->id,
                    'class_name' => $className,
                ];
            }

            foreach ($classTotals as $className => $total) {
                DB::table('mahasiswa_kelas')->where('id', $classIds[$className])->update([
                    'jumlah' => $total,
                    'updated_at' => now(),
                ]);
            }
        }

        return $assignments;
    }

    /**
     * @param  array<int, array{student_id: int, program_id: int, class_name: string}>  $assignments
     * @param  Collection<int, object>  $schedules
     * @param  array<string, int>  $result
     */
    private function prepareStudyPlans(array $assignments, Collection $schedules, array &$result): void
    {
        $scheduleMap = $schedules->groupBy(
            fn (object $schedule): string => $schedule->id_program_kuliah.'|'.$schedule->kelas,
        );

        foreach ($assignments as $assignment) {
            $krsId = DB::table('krs_mahasiswa')
                ->where('id_mahasiswa', $assignment['student_id'])
                ->where('id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
                ->whereNull('deleted_at')
                ->value('id');

            if ($krsId === null) {
                $krsId = DB::table('krs_mahasiswa')->insertGetId([
                    'id_prodi' => self::STUDY_PROGRAM_ID,
                    'id_mahasiswa' => $assignment['student_id'],
                    'id_tahun_akademik' => self::ACADEMIC_PERIOD_ID,
                    'is_approve' => true,
                    'is_mbkm' => false,
                    'keterangan' => 'Disiapkan dari jadwal Kurikulum 2024 Program Studi Meteorologi.',
                    'tgl_approve' => now(),
                    'status' => 'approve',
                    'created_at' => now(),
                ]);
                $result['study_plans_created']++;
            } else {
                DB::table('krs_mahasiswa')->where('id', $krsId)->update([
                    'is_approve' => true,
                    'status' => 'approve',
                    'tgl_approve' => now(),
                    'updated_at' => now(),
                ]);
            }

            $key = $assignment['program_id'].'|'.$assignment['class_name'];
            $studentSchedules = $scheduleMap->get($key, collect());

            if ($studentSchedules->isEmpty()) {
                throw new RuntimeException("Jadwal {$key} tidak ditemukan saat membuat KRS.");
            }

            foreach ($studentSchedules as $schedule) {
                $contract = DB::table('krs_mahasiswa_matkul')
                    ->where('id_krs_mahasiswa', $krsId)
                    ->where('id_matkul', $schedule->id_matkul)
                    ->whereNull('deleted_at')
                    ->first(['id', 'id_jadwal_kelas_matkul']);

                $attributes = [
                    'sks' => (int) $schedule->sks,
                    'id_jadwal_kelas_matkul' => (int) $schedule->id,
                    'is_upload' => false,
                    'is_approve' => true,
                    'notes' => 'Sinkronisasi rombel '.$assignment['class_name'].' periode 2026/2027 GANJIL.',
                    'is_mbkm' => false,
                    'updated_at' => now(),
                ];

                if ($contract === null) {
                    DB::table('krs_mahasiswa_matkul')->insert([
                        'id_krs_mahasiswa' => $krsId,
                        'id_matkul' => (int) $schedule->id_matkul,
                        ...$attributes,
                        'created_at' => now(),
                    ]);
                    $result['course_contracts_created']++;
                } elseif ((int) $contract->id_jadwal_kelas_matkul !== (int) $schedule->id) {
                    DB::table('krs_mahasiswa_matkul')->where('id', $contract->id)->update($attributes);
                    $result['course_contracts_updated']++;
                }
            }
        }
    }

    /**
     * @param  Collection<int, object>  $scheduledCourses
     * @param  array<string, int>  $result
     */
    private function prepareCoursePlans(Collection $scheduledCourses, array &$result): void
    {
        foreach ($scheduledCourses as $course) {
            $lecturerId = DB::table('jadwal_kelas_dosen as jd')
                ->join('jadwal_kelas_matkul as j', 'j.id', '=', 'jd.id_jadwal_kelas_matkul')
                ->join('program_kuliah as pk', 'pk.id', '=', 'j.id_program_kuliah')
                ->where('pk.id_kurikulum', self::CURRICULUM_ID)
                ->where('j.id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
                ->where('j.id_matkul', $course->id_matkul)
                ->whereNull('jd.deleted_at')
                ->whereNull('j.deleted_at')
                ->orderByDesc('jd.is_primary')
                ->orderBy('j.id')
                ->value('jd.id_dosen');

            if ($lecturerId === null) {
                throw new RuntimeException("Dosen penyusun untuk {$course->kode} tidak ditemukan.");
            }

            $rpsId = DB::table('obe_rps')
                ->where('id_kurikulum_matkul', $course->id_kurikulum_matkul)
                ->where('id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
                ->whereNull('deleted_at')
                ->value('id');

            if ($rpsId === null) {
                $rpsId = DB::table('obe_rps')->insertGetId([
                    'id_kurikulum_matkul' => (int) $course->id_kurikulum_matkul,
                    'id_tahun_akademik' => self::ACADEMIC_PERIOD_ID,
                    'id_dosen_staff_penyusun' => (int) $lecturerId,
                    'kode_dokumen' => 'RPS-'.$course->kode.'-2026-GANJIL',
                    'versi' => '1.0',
                    'deskripsi' => 'RPS draft terstruktur dari CPMK Kurikulum 2024 Program Studi Meteorologi; memerlukan review dosen penyusun.',
                    'pustaka' => json_encode([], JSON_THROW_ON_ERROR),
                    'status' => 'draft',
                    'created_at' => now(),
                ]);
                $result['course_plans_created']++;
            }

            $outcomeLinks = DB::table('obe_cpmk_cpl as cc')
                ->join('obe_cpmk as c', 'c.id', '=', 'cc.id_obe_cpmk')
                ->where('c.id_kurikulum_matkul', $course->id_kurikulum_matkul)
                ->whereNull('c.deleted_at')
                ->orderBy('c.urutan')
                ->orderBy('c.id')
                ->get(['cc.id', 'c.kode', 'c.deskripsi']);

            if ($outcomeLinks->isEmpty()) {
                throw new RuntimeException("CPMK untuk {$course->kode} tidak tersedia.");
            }

            for ($week = 1; $week <= 16; $week++) {
                $isMidterm = $week === 8;
                $isFinal = $week === 16;
                $isAssessment = $isMidterm || $isFinal;
                $outcome = $outcomeLinks[($week - 1) % $outcomeLinks->count()];

                $meetingId = DB::table('obe_rps_pertemuan')
                    ->where('id_obe_rps', $rpsId)
                    ->where('minggu_ke', $week)
                    ->whereNull('deleted_at')
                    ->value('id');

                if ($meetingId === null) {
                    $meetingId = DB::table('obe_rps_pertemuan')->insertGetId([
                        'id_obe_rps' => $rpsId,
                        'minggu_ke' => $week,
                        'materi' => $isAssessment
                            ? (($isMidterm ? 'Evaluasi Tengah Semester: ' : 'Evaluasi Akhir Semester: ').$course->nama_matkul_ind)
                            : $outcome->kode.' — '.$outcome->deskripsi,
                        'metode' => $isAssessment ? 'Asesmen terstruktur' : 'Ceramah, diskusi, studi kasus, dan latihan terarah',
                        'aktivitas' => $isAssessment
                            ? 'Mahasiswa menyelesaikan evaluasi capaian pembelajaran.'
                            : 'Mahasiswa mempelajari, mendiskusikan, dan menerapkan capaian pembelajaran '.$outcome->kode.'.',
                        'estimasi_waktu' => max(50, (int) $course->sks * 50),
                        'is_assesment' => $isAssessment,
                        'id_obe_metode_assesment' => $isMidterm ? self::MIDTERM_METHOD_ID : ($isFinal ? self::FINAL_METHOD_ID : null),
                        'is_group_based' => false,
                        'is_rubric_based' => false,
                        'created_at' => now(),
                    ]);
                    $result['course_plan_meetings_created']++;
                }

                $linksForMeeting = $isAssessment ? $outcomeLinks : collect([$outcome]);
                foreach ($linksForMeeting as $link) {
                    $exists = DB::table('obe_rps_pertemuan_cpmk')
                        ->where('id_obe_rps_pertemuan', $meetingId)
                        ->where('id_obe_cpmk_cpl', $link->id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if (! $exists) {
                        DB::table('obe_rps_pertemuan_cpmk')->insert([
                            'id_obe_rps_pertemuan' => $meetingId,
                            'id_obe_cpmk_cpl' => $link->id,
                            'id_obe_sub_cpmk' => null,
                            'created_at' => now(),
                        ]);
                        $result['meeting_outcome_links_created']++;
                    }
                }
            }

            foreach ([self::MIDTERM_METHOD_ID => 40, self::FINAL_METHOD_ID => 60] as $methodId => $weight) {
                $exists = DB::table('obe_assesment_component')
                    ->where('id_obe_rps', $rpsId)
                    ->where('id_obe_metode_assesment', $methodId)
                    ->whereNull('deleted_at')
                    ->exists();

                if (! $exists) {
                    DB::table('obe_assesment_component')->insert([
                        'id_obe_rps' => $rpsId,
                        'id_obe_metode_assesment' => $methodId,
                        'bobot_nilai_akhir' => $weight,
                        'skor_maksimal' => 100,
                        'is_rubric_based' => false,
                        'is_group_task' => false,
                        'created_at' => now(),
                    ]);
                    $result['assessment_components_created']++;
                }
            }
        }
    }

    /** @return array<string, int> */
    private function emptyResult(): array
    {
        return [
            'periods_updated' => 0,
            'schedules_updated' => 0,
            'classes_created' => 0,
            'students_assigned' => 0,
            'study_plans_created' => 0,
            'course_contracts_created' => 0,
            'course_contracts_updated' => 0,
            'course_plans_created' => 0,
            'course_plan_meetings_created' => 0,
            'meeting_outcome_links_created' => 0,
            'assessment_components_created' => 0,
        ];
    }
}
