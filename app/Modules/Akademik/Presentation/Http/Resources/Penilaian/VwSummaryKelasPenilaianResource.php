<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwSummaryKelasPenilaianResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_jadwal_kelas_matkul' => $this->resource->id_jadwal_kelas_matkul,
            'id_program_kuliah' => $this->resource->id_program_kuliah,
            'id_prodi' => $this->resource->id_prodi,
            'kode_prodi' => $this->resource->kode_prodi,
            'prodi' => $this->resource->prodi,
            'id_prodi_kelas' => $this->resource->id_prodi_kelas,
            'prodi_kelas' => $this->resource->prodi_kelas,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'tahun_akademik' => $this->resource->tahun_akademik,
            'semester' => $this->resource->semester,
            'id_matkul' => $this->resource->id_matkul,
            'kode_matkul' => $this->resource->kode_matkul,
            'nama_matkul' => $this->resource->nama_matkul,
            'kelas' => $this->resource->kelas,
            'sks' => $this->resource->sks,
            'id_hari' => $this->resource->id_hari,
            'hari' => $this->resource->hari,
            'jam_start' => $this->resource->jam_start,
            'jam_end' => $this->resource->jam_end,
            'id_ruangan' => $this->resource->id_ruangan,
            'kode_ruangan' => $this->resource->kode_ruangan,
            'nama_ruangan' => $this->resource->nama_ruangan,
            'jumlah_mahasiswa' => $this->resource->jumlah_mahasiswa,
            'jumlah_sudah_dinilai' => $this->resource->jumlah_sudah_dinilai,
            'jumlah_belum_dinilai' => $this->resource->jumlah_belum_dinilai,
            'persentase_sudah_dinilai' => $this->resource->persentase_sudah_dinilai,
            'semua_sudah_dinilai' => $this->resource->semua_sudah_dinilai,

        ];
    }
}