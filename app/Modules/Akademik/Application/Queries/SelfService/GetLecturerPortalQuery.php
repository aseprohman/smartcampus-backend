<?php

namespace App\Modules\Akademik\Application\Queries\SelfService;

use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use Illuminate\Support\Facades\DB;
use App\Modules\Akademik\Application\Services\SelfService\EffectiveLecturerAdvisoryService;

final class GetLecturerPortalQuery
{
    public function __construct(private readonly EffectiveLecturerAdvisoryService $advisories) {}

    /** @return array<string, mixed>|null */
    public function context(int $lecturerId, ?int $semesterId = null): ?array
    {
        $lecturer = DosenStaff::query()
            ->with([
                'hrBiodata.photo',
                'unitKerja',
                'statusDosenStaf',
                'jabatanFungsional',
                'jabatanStruktural',
            ])
            ->find($lecturerId);
        if (! $lecturer instanceof DosenStaff) {
            return null;
        }

        $activeSemesterId = DB::table('vw_smt_aktif')->value('id');
        $activeSemester = $activeSemesterId === null
            ? null
            : MTahunAkademik::query()->find((int) $activeSemesterId);
        $selectedSemesterId = $semesterId ?? ($activeSemesterId === null ? null : (int) $activeSemesterId);

        return [
            'id_semester_aktif' => $activeSemesterId === null ? null : (int) $activeSemesterId,
            'lecturer' => [
                'nip' => $lecturer->nip,
                'nidn' => $lecturer->nidn,
                'name' => $lecturer->hrBiodata?->nama_lengkap,
                'photo_url' => $lecturer->hrBiodata?->photo?->file_preview,
                'unit_name' => $lecturer->unitKerja?->unit_kerja,
                'status' => $lecturer->statusDosenStaf?->status,
                'functional_position' => $lecturer->jabatanFungsional?->jabatan,
                'structural_position' => $lecturer->jabatanStruktural?->jabatan,
            ],
            'active_semester' => $activeSemester === null ? null : [
                'id' => (int) $activeSemester->getKey(),
                'label' => $activeSemester->label,
                'is_active' => true,
                'start_date' => $activeSemester->start_date?->format('Y-m-d'),
                'end_date' => $activeSemester->end_date?->format('Y-m-d'),
            ],
            'selected_semester_id' => $selectedSemesterId,
            'semesters' => MTahunAkademik::query()
                ->orderByDesc('tahun_1')
                ->orderByDesc('jenis')
                ->get()
                ->map(static fn (MTahunAkademik $semester): array => [
                    'id' => (int) $semester->getKey(),
                    'label' => $semester->label,
                    'is_active' => (bool) $semester->is_active,
                    'start_date' => $semester->start_date?->format('Y-m-d'),
                    'end_date' => $semester->end_date?->format('Y-m-d'),
                ])->values()->all(),
            'dosen_perwalian' => DosenPerwalian::query()
                ->with(['mahasiswa.hrBiodata', 'mahasiswa.prodi', 'mahasiswa.prodiKelas'])
                ->whereIn('id', $selectedSemesterId === null ? [] : $this->advisories->assignmentIds($lecturerId, $selectedSemesterId))
                ->orderByDesc('id_tahun_akademik')
                ->orderBy('id')
                ->get()
                ->map(static fn (DosenPerwalian $assignment): array => [
                    'id' => (int) $assignment->getKey(),
                    'student_id' => $assignment->id_mahasiswa === null ? null : (int) $assignment->id_mahasiswa,
                    'nim' => $assignment->mahasiswa?->nim,
                    'name' => $assignment->mahasiswa?->hrBiodata?->nama_lengkap,
                    'study_program' => $assignment->mahasiswa?->prodi?->prodi,
                    'class_name' => $assignment->mahasiswa?->prodiKelas?->kelas,
                    'appointed_period_id' => $assignment->id_tahun_akademik === null ? null : (int) $assignment->id_tahun_akademik,
                ])->values()->all(),
            'dosen_matkul' => DosenMatkul::query()
                ->with('matkul')
                ->where('id_dosen', $lecturerId)
                ->orderBy('id')
                ->get()
                ->map(static fn (DosenMatkul $assignment): array => [
                    'id' => (int) $assignment->getKey(),
                    'course_id' => (int) $assignment->id_matkul,
                    'code' => $assignment->matkul?->kode,
                    'name' => $assignment->matkul?->nama_matkul_ind,
                    'credits' => $assignment->matkul?->sks,
                ])->values()->all(),
            'kelas' => JadwalKelasMatkul::query()
                ->with(['matkul', 'hari', 'ruangan', 'prodi', 'prodiKelas'])
                ->withCount(['krsMahasiswaMatkul as student_count' => static function ($query): void {
                    $query->whereNull('deleted_at');
                }])
                ->whereHas('jadwalKelasDosen', static function ($query) use ($lecturerId): void {
                    $query->where('id_dosen', $lecturerId)->whereNull('deleted_at');
                })
                ->when($selectedSemesterId !== null, static fn ($query) => $query->where('id_tahun_akademik', $selectedSemesterId))
                ->leftJoin('vw_jadwal_pertemuan as progress', 'progress.id_jadwal_kelas_matkul', '=', 'jadwal_kelas_matkul.id')
                ->select('jadwal_kelas_matkul.*', DB::raw('COALESCE(progress.jml_pertemuan, 0) as completed_meetings'))
                ->orderBy('jadwal_kelas_matkul.id')
                ->get()
                ->map(static fn (JadwalKelasMatkul $class): array => [
                    'id' => (int) $class->getKey(),
                    'course_code' => $class->matkul?->kode,
                    'course_name' => $class->matkul?->nama_matkul_ind,
                    'credits' => $class->sks ?? (($class->matkul?->sks_teori ?? 0) + ($class->matkul?->sks_praktikum ?? 0)),
                    'class_name' => $class->prodiKelas?->kelas ?? $class->kelas,
                    'study_program' => $class->prodi?->prodi,
                    'student_count' => (int) ($class->student_count ?? 0),
                    'day' => $class->hari?->hari,
                    'start_time' => $class->jam_start,
                    'end_time' => $class->jam_end,
                    'room' => $class->ruangan?->nama_ruangan ?? $class->ruangan?->kode,
                    'completed_meetings' => (int) ($class->completed_meetings ?? 0),
                    'total_meetings' => (int) ($class->jml_pertemuan ?? 0),
                ])->values()->all(),
        ];
    }
}
