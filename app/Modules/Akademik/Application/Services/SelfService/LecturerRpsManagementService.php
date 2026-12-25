<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LecturerRpsManagementService
{
    /** @param array<string, mixed> $data */
    public function create(int $lecturerId, array $data): int
    {
        $this->assertEligibleCourse($lecturerId, (int) $data['id_kurikulum_matkul']);
        $exists = DB::table('obe_rps')->where('id_kurikulum_matkul', $data['id_kurikulum_matkul'])->where('id_tahun_akademik', $data['id_tahun_akademik'])->where('id_dosen_staff_penyusun', $lecturerId)->whereNull('deleted_at')->exists();
        if ($exists) throw ValidationException::withMessages(['id_kurikulum_matkul' => 'RPS untuk mata kuliah dan periode ini sudah tersedia.']);

        return (int) DB::table('obe_rps')->insertGetId([...$this->metadata($data), 'id_kurikulum_matkul' => $data['id_kurikulum_matkul'], 'id_tahun_akademik' => $data['id_tahun_akademik'], 'id_dosen_staff_penyusun' => $lecturerId, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** @param array<string, mixed> $data */
    public function update(int $lecturerId, int $rpsId, array $data): void
    {
        $this->editableRps($lecturerId, $rpsId);
        DB::table('obe_rps')->where('id', $rpsId)->update([...$this->metadata($data), 'updated_at' => now()]);
    }

    public function submit(int $lecturerId, int $rpsId): void
    {
        $rps = $this->editableRps($lecturerId, $rpsId);
        $meetings = DB::table('obe_rps_pertemuan')->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->count();
        if ($meetings < 1) throw ValidationException::withMessages(['meetings' => 'Tambahkan sedikitnya satu rencana pertemuan sebelum mengajukan RPS.']);
        $mappedMeetings = DB::table('obe_rps_pertemuan as meeting')->join('obe_rps_pertemuan_cpmk as outcome', 'outcome.id_obe_rps_pertemuan', '=', 'meeting.id')->where('meeting.id_obe_rps', $rpsId)->whereNull('meeting.deleted_at')->whereNull('outcome.deleted_at')->distinct()->count('meeting.id');
        if ($mappedMeetings !== $meetings) throw ValidationException::withMessages(['outcomes' => 'Setiap pertemuan wajib memiliki CPMK atau Sub-CPMK.']);
        $assessmentWeight = (float) DB::table('obe_assesment_component')->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->sum('bobot_nilai_akhir');
        if (abs($assessmentWeight - 100) > 0.001) throw ValidationException::withMessages(['assessments' => 'Total bobot komponen penilaian harus tepat 100%.']);
        DB::table('obe_rps')->where('id', $rpsId)->update(['status' => 'submitted', 'updated_at' => now()]);
    }

    public function delete(int $lecturerId, int $rpsId): void
    {
        $this->editableRps($lecturerId, $rpsId);
        DB::transaction(function () use ($rpsId): void {
            DB::table('obe_rps_pertemuan')->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->update(['deleted_at' => now()]);
            DB::table('obe_rps')->where('id', $rpsId)->update(['deleted_at' => now(), 'updated_at' => now()]);
        });
    }

    /** @param array<string, mixed> $data */
    public function saveMeeting(int $lecturerId, int $rpsId, array $data, ?int $meetingId = null): int
    {
        $rps = $this->editableRps($lecturerId, $rpsId);
        $attributes = ['minggu_ke' => $data['week'], 'materi' => $data['material'], 'metode' => $data['method'] ?? null, 'aktivitas' => $data['activity'] ?? null, 'estimasi_waktu' => $data['duration'] ?? null, 'is_assesment' => (bool) ($data['is_assessment'] ?? false), 'updated_at' => now()];
        if ($meetingId === null) {
            $meetingId = (int) DB::table('obe_rps_pertemuan')->insertGetId([...$attributes, 'id_obe_rps' => $rpsId, 'created_at' => now()]);
        } else {
            $exists = DB::table('obe_rps_pertemuan')->where('id', $meetingId)->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->exists();
            if (! $exists) throw ValidationException::withMessages(['meeting' => 'Pertemuan RPS tidak ditemukan.']);
            DB::table('obe_rps_pertemuan')->where('id', $meetingId)->update($attributes);
        }
        $this->syncMeetingOutcomes($meetingId, (int) $rps->id_kurikulum_matkul, $data['outcomes']);
        return $meetingId;
    }

    public function deleteMeeting(int $lecturerId, int $rpsId, int $meetingId): void
    {
        $this->editableRps($lecturerId, $rpsId);
        DB::table('obe_rps_pertemuan_cpmk')->where('id_obe_rps_pertemuan', $meetingId)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);
        DB::table('obe_rps_pertemuan')->where('id', $meetingId)->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);
    }

    /** @param array<string, mixed> $data */
    public function saveAssessment(int $lecturerId, int $rpsId, array $data, ?int $assessmentId = null): int
    {
        $this->editableRps($lecturerId, $rpsId);
        $otherWeight = (float) DB::table('obe_assesment_component')->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->when($assessmentId !== null, static fn ($query) => $query->where('id', '!=', $assessmentId))->sum('bobot_nilai_akhir');
        if ($otherWeight + (float) $data['weight'] > 100.001) throw ValidationException::withMessages(['weight' => 'Akumulasi bobot penilaian tidak boleh melebihi 100%.']);
        $attributes = ['id_obe_metode_assesment' => $data['id_obe_metode_assesment'], 'bobot_nilai_akhir' => $data['weight'], 'skor_maksimal' => $data['maximum_score'] ?? 100, 'is_rubric_based' => (bool) ($data['is_rubric_based'] ?? false), 'is_group_task' => (bool) ($data['is_group_task'] ?? false), 'updated_at' => now()];
        if ($assessmentId === null) return (int) DB::table('obe_assesment_component')->insertGetId([...$attributes, 'id_obe_rps' => $rpsId, 'created_at' => now()]);
        $updated = DB::table('obe_assesment_component')->where('id', $assessmentId)->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->update($attributes);
        if ($updated < 1) throw ValidationException::withMessages(['assessment' => 'Komponen penilaian tidak ditemukan.']);
        return $assessmentId;
    }

    public function deleteAssessment(int $lecturerId, int $rpsId, int $assessmentId): void
    {
        $this->editableRps($lecturerId, $rpsId);
        DB::table('obe_assesment_component')->where('id', $assessmentId)->where('id_obe_rps', $rpsId)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);
    }

    private function assertEligibleCourse(int $lecturerId, int $curriculumCourseId): void
    {
        $eligible = DB::table('m_kurikulum_matkul as km')->join('dosen_matkul as dm', 'dm.id_matkul', '=', 'km.id_matkul')->where('km.id', $curriculumCourseId)->where('dm.id_dosen', $lecturerId)->whereNull('km.deleted_at')->whereNull('dm.deleted_at')->exists();
        if (! $eligible) throw new AuthorizationException('Mata kuliah tidak termasuk penugasan dosen.');
    }

    private function editableRps(int $lecturerId, int $rpsId): object
    {
        $rps = DB::table('obe_rps')->where('id', $rpsId)->where('id_dosen_staff_penyusun', $lecturerId)->whereNull('deleted_at')->first();
        if ($rps === null) throw new AuthorizationException('RPS tidak ditemukan untuk dosen aktif.');
        if (! in_array($rps->status, ['draft', 'revision', 'rejected'], true)) throw ValidationException::withMessages(['status' => 'RPS yang sudah diajukan atau disetujui tidak dapat diubah.']);
        return $rps;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function metadata(array $data): array
    {
        return ['kode_dokumen' => $data['document_code'] ?? null, 'deskripsi' => $data['description'] ?? null, 'pustaka' => json_encode($data['references'] ?? [], JSON_THROW_ON_ERROR)];
    }

    /** @param array<int, array<string, mixed>> $outcomes */
    private function syncMeetingOutcomes(int $meetingId, int $curriculumCourseId, array $outcomes): void
    {
        $rows = [];
        foreach ($outcomes as $outcome) {
            $cpmkId = (int) $outcome['cpmk_id'];
            $subCpmkId = isset($outcome['sub_cpmk_id']) ? (int) $outcome['sub_cpmk_id'] : null;
            $validCpmk = DB::table('obe_cpmk_cpl as mapping')->join('obe_cpmk as cpmk', 'cpmk.id', '=', 'mapping.id_obe_cpmk')->where('mapping.id', $cpmkId)->where('cpmk.id_kurikulum_matkul', $curriculumCourseId)->whereNull('cpmk.deleted_at')->exists();
            if (! $validCpmk) throw ValidationException::withMessages(['outcomes' => 'CPMK tidak sesuai dengan kurikulum mata kuliah RPS.']);
            if ($subCpmkId !== null && ! DB::table('obe_sub_cpmk')->where('id', $subCpmkId)->where('id_obe_cpmk_cpl', $cpmkId)->whereNull('deleted_at')->exists()) throw ValidationException::withMessages(['outcomes' => 'Sub-CPMK tidak sesuai dengan CPMK yang dipilih.']);
            $rows[] = ['id_obe_rps_pertemuan' => $meetingId, 'id_obe_cpmk_cpl' => $cpmkId, 'id_obe_sub_cpmk' => $subCpmkId, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::transaction(function () use ($meetingId, $rows): void {
            DB::table('obe_rps_pertemuan_cpmk')->where('id_obe_rps_pertemuan', $meetingId)->delete();
            DB::table('obe_rps_pertemuan_cpmk')->insert($rows);
        });
    }
}
