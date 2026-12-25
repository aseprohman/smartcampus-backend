<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitasResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        return MahasiswaAktivitaResource::openApiSchema();
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'is_flagship' => $this->resource->is_flagship,
            'is_kelompok' => $this->resource->is_kelompok,
            'id_jenis_aktivitas' => $this->resource->id_jenis_aktivitas,
            'id_prodi' => $this->resource->id_prodi,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'jenis_aktivitas' => $this->resource->jenisAktivitas?->jenis_aktivitas,
            'prodi' => $this->resource->prodi?->label,
            'tahun_akademik' => $this->resource->tahunAkademik?->label,
            'judul' => $this->resource->judul,
            'keterangan' => $this->resource->keterangan,
            'lokasi' => $this->resource->lokasi,
            'sk_tugas' => $this->resource->sk_tugas,
            'tanggal_sk_tugas' => $this->resource->tanggal_sk_tugas,
            'tanggal_mulai' => $this->resource->tanggal_mulai,
            'tanggal_selesai' => $this->resource->tanggal_selesai,
            'id_feeder' => $this->resource->id_feeder,
            'is_approved' => $this->resource->is_approved,
            'status' => $this->resource->status,
            'datas' => $this->resource->datas,
            'is_mbkm' => $this->resource->is_mbkm,
            'jenis_anggota' => $this->resource->jenis_anggota,
            'is_upload' => $this->resource->is_upload,
            'jumlah_personel' => (int) ($this->resource->mahasiswa_aktivitas_personel_count ?? 0),
            'jumlah_pembimbing' => (int) ($this->resource->mahasiswa_aktivitas_pembimbing_count ?? 0),
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
