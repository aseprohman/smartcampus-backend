<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Jadwal;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class JadwalKelasMatkulResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_program_kuliah' => $this->resource->id_program_kuliah,
            'id_prodi' => $this->resource->id_prodi,
            'id_prodi_kelas' => $this->resource->id_prodi_kelas,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'id_matkul' => $this->resource->id_matkul,
            'kelas' => $this->resource->kelas,
            'id_hari' => $this->resource->id_hari,
            'id_ruangan' => $this->resource->id_ruangan,
            'sks' => $this->resource->sks,
            'jam_start' => $this->resource->jam_start,
            'jam_end' => $this->resource->jam_end,
            'tgl_mulai' => $this->resource->tgl_mulai,
            'jml_pertemuan' => $this->resource->jml_pertemuan,
            'jml_pertemuan_realisasi' => (int) ($this->resource->jml_pertemuan_realisasi ?? 0),
            'is_uts' => (bool) ($this->resource->is_uts ?? false),
            'is_uas' => (bool) ($this->resource->is_uas ?? false),
            'jml_pengajar' => $this->resource->jml_pengajar,
            'codegen' => $this->resource->codegen,
            'is_final' => $this->resource->is_final,
            'is_dateplan' => $this->resource->is_dateplan,
            'css_class' => $this->resource->css_class,
            'id_dosen' => $this->resource->jadwalKelasDosen->pluck('id_dosen')->values()->all(),
            'id_feeder' => $this->resource->id_feeder,
            'is_validasi' => $this->resource->is_validasi,
            'is_online' => $this->resource->is_online,
            'tgl_akhir' => $this->resource->tgl_akhir,
            'tgl_tutup' => $this->resource->tgl_tutup,
            'kapasitas' => $this->resource->kapasitas,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'programKuliah' => $this->resource->programKuliah,
            'tahunAkademik' => $this->resource->tahunAkademik,
            'matkul' => $this->resource->matkul,
            'hari' => $this->resource->hari,
            'ruangan' => $this->resource->ruangan,
            'prodi' => $this->resource->prodi,
            'prodiKelas' => $this->resource->prodiKelas,
            'jadwalKelasDosen' => $this->resource->jadwalKelasDosen,
        ];
    }
}
