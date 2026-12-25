<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Penilaian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class StudiTranskripResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'nomor_ijasah' => $this->resource->nomor_ijasah,
            'nomor_transkrip' => $this->resource->nomor_transkrip,
            'tgl_lulus' => $this->resource->tgl_lulus,
            'total_sks' => $this->resource->total_sks,
            'ipk' => $this->resource->ipk,
            'judul_ind' => $this->resource->judul_ind,
            'judul_en' => $this->resource->judul_en,
            'kota' => $this->resource->kota,
            'tanggal' => $this->resource->tanggal,
            'ketua_baak' => $this->resource->ketua_baak,
            'nidn_baak' => $this->resource->nidn_baak,
            'is_final' => $this->resource->is_final,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'jalur' => $this->resource->jalur,
            'bimbingan_awal' => $this->resource->bimbingan_awal,
            'bimbingan_akhir' => $this->resource->bimbingan_akhir,
            'keterangan' => $this->resource->keterangan,
            'skhun' => $this->resource->skhun,
            'no_peserta_ujian' => $this->resource->no_peserta_ujian,
            'sert_prof' => $this->resource->sert_prof,
            'a_pindah_mhs_asing' => $this->resource->a_pindah_mhs_asing,
            'id_pt_asal' => $this->resource->id_pt_asal,
            'id_prodi_asal' => $this->resource->id_prodi_asal,
            'bidang_mayor' => $this->resource->bidang_mayor,
            'bidang_minor' => $this->resource->bidang_minor,
            'no_sertifikat_profesi' => $this->resource->no_sertifikat_profesi,
            'mahasiswa' => $this->resource->mahasiswa,
        ];
    }
}