<?php

namespace App\Modules\Akademik\Application\Queries\SelfService;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class GetLecturerAcademicProfileQuery
{
    /** @return array<string, mixed> */
    public function workload(int $lecturerId, ?int $periodId): array
    {
        $records = $this->teachingRecords($lecturerId, $periodId);
        $planned = $records->sum('planned_meetings');
        $completed = $records->sum('completed_meetings');

        return ['summary' => ['credits' => $records->sum('credits'), 'classes' => $records->count(), 'students' => $records->sum('students'), 'planned_meetings' => $planned, 'completed_meetings' => $completed, 'completion' => $planned > 0 ? (int) round($completed / $planned * 100) : 0], 'records' => $records->all()];
    }

    /** @return array<string, mixed> */
    public function courses(int $lecturerId, ?int $periodId): array
    {
        $records = DB::table('dosen_matkul as assignment')
            ->join('m_matkul as mk', 'mk.id', '=', 'assignment.id_matkul')
            ->leftJoin('m_prodi as prodi', 'prodi.id', '=', 'mk.id_prodi')
            ->leftJoin('jadwal_kelas_dosen as jkd', static function ($join) use ($lecturerId): void { $join->on('jkd.id_dosen', '=', 'assignment.id_dosen')->whereNull('jkd.deleted_at'); })
            ->leftJoin('jadwal_kelas_matkul as jkm', static function ($join) use ($periodId): void { $join->on('jkm.id', '=', 'jkd.id_jadwal_kelas_matkul')->on('jkm.id_matkul', '=', 'assignment.id_matkul')->whereNull('jkm.deleted_at'); if ($periodId !== null) $join->where('jkm.id_tahun_akademik', $periodId); })
            ->where('assignment.id_dosen', $lecturerId)->whereNull('assignment.deleted_at')
            ->groupBy('assignment.id', 'mk.id', 'prodi.prodi')
            ->selectRaw('assignment.id, mk.kode as course_code, mk.nama_matkul_ind as course_name, prodi.prodi as study_program, COALESCE(mk.sks_teori, 0) + COALESCE(mk.sks_praktikum, 0) as credits, COUNT(DISTINCT jkm.id) as classes')
            ->orderBy('mk.nama_matkul_ind')->get()->map(static fn (object $row): array => ['id' => (int) $row->id, 'course_code' => $row->course_code, 'course_name' => $row->course_name, 'study_program' => $row->study_program, 'credits' => (int) $row->credits, 'classes' => (int) $row->classes])->values();

        return ['summary' => ['courses' => $records->count(), 'classes' => $records->sum('classes'), 'credits' => $records->sum('credits')], 'records' => $records->all()];
    }

    /** @return array<string, mixed> */
    public function rps(int $lecturerId, ?int $periodId): array
    {
        $meetingCounts = DB::table('obe_rps_pertemuan')->selectRaw('id_obe_rps, COUNT(*) as meetings')->whereNull('deleted_at')->groupBy('id_obe_rps');
        $records = DB::table('obe_rps as rps')->join('m_kurikulum_matkul as km', 'km.id', '=', 'rps.id_kurikulum_matkul')->join('m_matkul as mk', 'mk.id', '=', 'km.id_matkul')->leftJoin('m_kurikulum as kur', 'kur.id', '=', 'km.id_kurikulum')->leftJoin('m_prodi as prodi', 'prodi.id', '=', 'kur.id_prodi')->leftJoin('m_tahun_akademik as period', 'period.id', '=', 'rps.id_tahun_akademik')->leftJoinSub($meetingCounts, 'meeting_count', 'meeting_count.id_obe_rps', '=', 'rps.id')->where('rps.id_dosen_staff_penyusun', $lecturerId)->whereNull('rps.deleted_at')->when($periodId !== null, static fn ($query) => $query->where('rps.id_tahun_akademik', $periodId))->selectRaw("rps.id, rps.id_kurikulum_matkul, rps.id_tahun_akademik, rps.kode_dokumen, rps.deskripsi, rps.pustaka, rps.status, rps.updated_at, mk.kode as course_code, mk.nama_matkul_ind as course_name, prodi.prodi as study_program, COALESCE(mk.sks_teori, 0) + COALESCE(mk.sks_praktikum, 0) as credits, COALESCE(meeting_count.meetings, 0) as meetings, CONCAT(period.tahun_1, '/', period.tahun_2, ' ', period.jenis) as semester")->orderByDesc('rps.updated_at')->get()->map(static fn (object $row): array => ['id' => (int) $row->id, 'id_kurikulum_matkul' => (int) $row->id_kurikulum_matkul, 'id_tahun_akademik' => (int) $row->id_tahun_akademik, 'document_code' => $row->kode_dokumen, 'description' => $row->deskripsi, 'references' => is_string($row->pustaka) ? (json_decode($row->pustaka, true) ?: []) : ((array) ($row->pustaka ?? [])), 'status' => $row->status, 'updated_at' => $row->updated_at, 'course_code' => $row->course_code, 'course_name' => $row->course_name, 'study_program' => $row->study_program, 'credits' => (int) $row->credits, 'meetings' => (int) $row->meetings, 'semester' => $row->semester])->values();
        $eligibleCourses = DB::table('dosen_matkul as dm')->join('m_kurikulum_matkul as km', 'km.id_matkul', '=', 'dm.id_matkul')->join('m_matkul as mk', 'mk.id', '=', 'km.id_matkul')->leftJoin('m_kurikulum as kur', 'kur.id', '=', 'km.id_kurikulum')->where('dm.id_dosen', $lecturerId)->whereNull('dm.deleted_at')->whereNull('km.deleted_at')->selectRaw("km.id, mk.id as course_id, mk.kode, mk.nama_matkul_ind, COALESCE(mk.sks_teori, 0) + COALESCE(mk.sks_praktikum, 0) as credits, CONCAT(mk.kode, ' - ', mk.nama_matkul_ind) as label, kur.kurikulum")->distinct()->orderBy('mk.nama_matkul_ind')->get()->map(static fn (object $item): array => ['id' => (int) $item->id, 'course_id' => (int) $item->course_id, 'code' => $item->kode, 'name' => $item->nama_matkul_ind, 'credits' => (int) $item->credits, 'label' => $item->label, 'curriculum' => $item->kurikulum])->all();
        return ['summary' => ['total' => $records->count(), 'approved' => $records->whereIn('status', ['approved', 'active'])->count(), 'draft' => $records->where('status', 'draft')->count(), 'submitted' => $records->where('status', 'submitted')->count(), 'revision' => $records->whereIn('status', ['revision', 'rejected'])->count()], 'eligible_courses' => $eligibleCourses, 'records' => $records->map(static fn (array $item): array => [...$item, 'can_edit' => in_array($item['status'], ['draft', 'revision', 'rejected'], true)])->all()];
    }

    /** @return array<string, mixed>|null */
    public function rpsDetail(int $lecturerId, int $rpsId): ?array
    {
        $rps = DB::table('obe_rps as rps')->join('m_kurikulum_matkul as km', 'km.id', '=', 'rps.id_kurikulum_matkul')->join('m_matkul as mk', 'mk.id', '=', 'km.id_matkul')->leftJoin('m_kurikulum as kur', 'kur.id', '=', 'km.id_kurikulum')->leftJoin('m_prodi as prodi', 'prodi.id', '=', 'kur.id_prodi')->leftJoin('m_tahun_akademik as period', 'period.id', '=', 'rps.id_tahun_akademik')->where('rps.id', $rpsId)->where('rps.id_dosen_staff_penyusun', $lecturerId)->whereNull('rps.deleted_at')->selectRaw("rps.id, rps.id_kurikulum_matkul, rps.id_tahun_akademik, km.id_kurikulum, rps.kode_dokumen, rps.deskripsi, rps.pustaka, rps.status, rps.approved_at, rps.updated_at, mk.kode as course_code, mk.nama_matkul_ind as course_name, prodi.prodi as study_program, COALESCE(mk.sks_teori, 0) + COALESCE(mk.sks_praktikum, 0) as credits, CONCAT(period.tahun_1, '/', period.tahun_2, ' ', period.jenis) as semester")->first();
        if ($rps === null) return null;

        $outcomes = DB::table('obe_rps_pertemuan_cpmk as outcome')->leftJoin('obe_cpmk_cpl as mapping', 'mapping.id', '=', 'outcome.id_obe_cpmk_cpl')->leftJoin('obe_cpmk as cpmk', 'cpmk.id', '=', 'mapping.id_obe_cpmk')->leftJoin('obe_sub_cpmk as sub', 'sub.id', '=', 'outcome.id_obe_sub_cpmk')->whereNull('outcome.deleted_at')->whereIn('outcome.id_obe_rps_pertemuan', DB::table('obe_rps_pertemuan')->select('id')->where('id_obe_rps', $rpsId)->whereNull('deleted_at'))->get(['outcome.id_obe_rps_pertemuan', 'outcome.id_obe_cpmk_cpl', 'outcome.id_obe_sub_cpmk', 'cpmk.kode as cpmk_code', 'cpmk.deskripsi as cpmk_description', 'sub.kode as sub_cpmk_code', 'sub.deskripsi as sub_cpmk_description'])->groupBy('id_obe_rps_pertemuan');
        $meetings = DB::table('obe_rps_pertemuan')->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->orderBy('minggu_ke')->get(['id', 'minggu_ke', 'materi', 'metode', 'aktivitas', 'estimasi_waktu', 'is_assesment'])->map(static fn (object $item): array => ['id' => (int) $item->id, 'week' => (int) $item->minggu_ke, 'material' => $item->materi, 'method' => $item->metode, 'activity' => $item->aktivitas, 'duration' => $item->estimasi_waktu === null ? null : (int) $item->estimasi_waktu, 'is_assessment' => (bool) $item->is_assesment, 'outcomes' => collect($outcomes->get($item->id, []))->map(static fn (object $outcome): array => ['cpmk_id' => (int) $outcome->id_obe_cpmk_cpl, 'sub_cpmk_id' => $outcome->id_obe_sub_cpmk === null ? null : (int) $outcome->id_obe_sub_cpmk, 'cpmk_code' => $outcome->cpmk_code, 'cpmk_description' => $outcome->cpmk_description, 'sub_cpmk_code' => $outcome->sub_cpmk_code, 'sub_cpmk_description' => $outcome->sub_cpmk_description])->all()])->all();
        $assessments = DB::table('obe_assesment_component as component')->leftJoin('obe_metode_assesment as method', 'method.id', '=', 'component.id_obe_metode_assesment')->where('component.id_obe_rps', $rpsId)->whereNull('component.deleted_at')->get(['component.id', 'component.id_obe_metode_assesment', 'method.metode', 'component.bobot_nilai_akhir', 'component.skor_maksimal', 'component.is_rubric_based', 'component.is_group_task'])->map(static fn (object $item): array => ['id' => (int) $item->id, 'method_id' => (int) $item->id_obe_metode_assesment, 'method' => $item->metode, 'weight' => (float) $item->bobot_nilai_akhir, 'maximum_score' => (float) $item->skor_maksimal, 'is_rubric_based' => (bool) $item->is_rubric_based, 'is_group_task' => (bool) $item->is_group_task])->all();
        $cpmkCatalog = DB::table('obe_cpmk_cpl as mapping')->join('obe_cpmk as cpmk', 'cpmk.id', '=', 'mapping.id_obe_cpmk')->where('cpmk.id_kurikulum_matkul', $rps->id_kurikulum_matkul)->whereNull('cpmk.deleted_at')->orderBy('cpmk.urutan')->get(['mapping.id', 'cpmk.kode', 'cpmk.deskripsi', 'cpmk.indikator'])->map(static fn (object $item): array => ['id' => (int) $item->id, 'code' => $item->kode, 'description' => $item->deskripsi, 'indicator' => $item->indikator, 'sub_cpmk' => DB::table('obe_sub_cpmk')->where('id_obe_cpmk_cpl', $item->id)->where('is_active', true)->whereNull('deleted_at')->orderBy('kode')->get(['id', 'kode', 'deskripsi', 'indikator', 'bobot_cpmk'])->map(static fn (object $sub): array => ['id' => (int) $sub->id, 'code' => $sub->kode, 'description' => $sub->deskripsi, 'indicator' => $sub->indikator, 'weight' => $sub->bobot_cpmk === null ? null : (int) $sub->bobot_cpmk])->all()])->all();
        $studyMaterials = DB::table('obe_bahan_kajian')->where('id_kurikulum', $rps->id_kurikulum)->whereNull('deleted_at')->orderBy('kelompok')->orderBy('nama_bahan_kajian')->get(['id', 'nama_bahan_kajian', 'deskripsi', 'kelompok', 'id_file'])->map(static fn (object $item): array => ['id' => (int) $item->id, 'name' => $item->nama_bahan_kajian, 'description' => $item->deskripsi, 'group' => $item->kelompok, 'file_id' => $item->id_file === null ? null : (int) $item->id_file])->all();
        $assessmentMethods = DB::table('obe_metode_assesment')->whereNull('deleted_at')->orderBy('metode')->get(['id', 'metode', 'deskripsi'])->map(static fn (object $item): array => ['id' => (int) $item->id, 'name' => $item->metode, 'description' => $item->deskripsi])->all();
        return ['id' => (int) $rps->id, 'id_kurikulum_matkul' => (int) $rps->id_kurikulum_matkul, 'id_tahun_akademik' => (int) $rps->id_tahun_akademik, 'document_code' => $rps->kode_dokumen, 'description' => $rps->deskripsi, 'references' => is_string($rps->pustaka) ? (json_decode($rps->pustaka, true) ?: []) : ((array) ($rps->pustaka ?? [])), 'status' => $rps->status, 'approved_at' => $rps->approved_at, 'updated_at' => $rps->updated_at, 'course_code' => $rps->course_code, 'course_name' => $rps->course_name, 'study_program' => $rps->study_program, 'credits' => (int) $rps->credits, 'semester' => $rps->semester, 'meetings' => $meetings, 'assessments' => $assessments, 'assessment_methods' => $assessmentMethods, 'cpmk' => $cpmkCatalog, 'study_materials' => $studyMaterials, 'can_edit' => in_array($rps->status, ['draft', 'revision', 'rejected'], true)];
    }

    /** @return array<string, mixed> */
    public function history(int $lecturerId, ?int $periodId): array
    {
        $teaching = $this->teachingRecords($lecturerId, $periodId)->map(static fn (array $row): array => ['id' => 'teaching-'.$row['id'], 'type' => 'teaching', 'date' => $row['semester'], 'title' => 'Mengampu '.$row['course_name'], 'detail' => trim(($row['class_name'] ?? 'Kelas').' · '.$row['credits'].' SKS · '.($row['study_program'] ?? 'Prodi'))]);
        $rps = collect($this->rps($lecturerId, $periodId)['records'])->map(static fn (array $row): array => ['id' => 'rps-'.$row['id'], 'type' => 'rps', 'date' => $row['semester'], 'title' => 'RPS '.$row['course_name'], 'detail' => 'Versi '.($row['version'] ?? '-').' · '.ucfirst($row['status'])]);
        $items = $teaching->concat($rps)->sortByDesc('date')->values();
        return ['summary' => ['semesters' => $teaching->pluck('date')->unique()->count(), 'activities' => $items->count(), 'teaching' => $teaching->count(), 'rps' => $rps->count()], 'records' => $items->all()];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function teachingRecords(int $lecturerId, ?int $periodId): Collection
    {
        $students = DB::table('krs_mahasiswa_matkul')->selectRaw('id_jadwal_kelas_matkul, COUNT(*) as total')->whereNull('deleted_at')->groupBy('id_jadwal_kelas_matkul');
        return DB::table('dosen_mengajar as dm')->join('m_matkul as mk', 'mk.id', '=', 'dm.id_matkul')->leftJoin('m_tahun_akademik as period', 'period.id', '=', 'dm.id_tahun_akademik')->leftJoin('jadwal_kelas_matkul as jkm', 'jkm.id', '=', 'dm.id_jadwal_kelas_matkul')->leftJoin('m_prodi as prodi', 'prodi.id', '=', 'jkm.id_prodi')->leftJoinSub($students, 'students', 'students.id_jadwal_kelas_matkul', '=', 'dm.id_jadwal_kelas_matkul')->where('dm.id_dosen', $lecturerId)->whereNull('dm.deleted_at')->when($periodId !== null, static fn ($query) => $query->where('dm.id_tahun_akademik', $periodId))->selectRaw("dm.id, dm.nama_kelas as class_name, dm.rencana_pertemuan as planned_meetings, dm.realisasi_pertemuan as completed_meetings, mk.kode as course_code, mk.nama_matkul_ind as course_name, prodi.prodi as study_program, COALESCE(mk.sks_teori, 0) + COALESCE(mk.sks_praktikum, 0) as credits, COALESCE(students.total, 0) as students, CONCAT(period.tahun_1, '/', period.tahun_2, ' ', period.jenis) as semester")->orderByDesc('dm.id_tahun_akademik')->get()->map(static fn (object $row): array => ['id' => (int) $row->id, 'class_name' => $row->class_name, 'planned_meetings' => (int) ($row->planned_meetings ?? 0), 'completed_meetings' => (int) ($row->completed_meetings ?? 0), 'course_code' => $row->course_code, 'course_name' => $row->course_name, 'study_program' => $row->study_program, 'credits' => (int) $row->credits, 'students' => (int) $row->students, 'semester' => $row->semester])->values();
    }
}
