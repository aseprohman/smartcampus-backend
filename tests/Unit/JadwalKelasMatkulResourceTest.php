<?php

namespace Tests\Unit;

use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Jadwal\JadwalKelasMatkulResource;
use App\Modules\Mahasiswa\Presentation\Http\Resources\SelfService\StudentStudyPlanClassResource;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Tests\TestCase;

final class JadwalKelasMatkulResourceTest extends TestCase
{
    public function test_id_dosen_uses_assigned_dosen_ids_for_grid(): void
    {
        $model = new JadwalKelasMatkul;
        $model->forceFill([
            'id' => 10,
            'id_dosen' => 'legacy-value',
        ]);
        $model->setRelation('jadwalKelasDosen', new Collection([
            (new JadwalKelasDosen)->forceFill(['id' => 501, 'id_dosen' => 21]),
            (new JadwalKelasDosen)->forceFill(['id' => 502, 'id_dosen' => 22]),
        ]));

        $result = JadwalKelasMatkulResource::make($model)->resolve(Request::create('/', 'GET'));

        self::assertSame([21, 22], $result['id_dosen']);
    }

    public function test_student_study_plan_class_resource_exposes_readable_schedule_relations(): void
    {
        $model = new JadwalKelasMatkul;
        $model->forceFill([
            'id' => 10,
            'id_matkul' => 20,
            'kelas' => 'A',
            'sks' => 3,
            'jml_pertemuan' => 14,
            'jml_pertemuan_realisasi' => 9,
        ]);
        $model->setRelation('matkul', (new \App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul)->forceFill([
            'kode' => 'IF101',
            'nama_matkul_ind' => 'Algoritma',
        ]));
        $model->setRelation('prodi', (new \App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi)->forceFill([
            'prodi' => 'Informatika',
        ]));
        $model->setRelation('jadwalKelasDosen', new Collection());

        $result = StudentStudyPlanClassResource::make($model)->resolve(Request::create('/', 'GET'));

        self::assertSame('Informatika', $result['study_program']);
        self::assertSame(14, $result['planned_meetings']);
        self::assertSame(9, $result['realized_meetings']);
        self::assertSame([], $result['lecturers']);
    }
}
