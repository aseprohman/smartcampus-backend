<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitaResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        $integer = ['type' => ['integer', 'null']];
        $string = ['type' => ['string', 'null']];
        $boolean = ['type' => ['boolean', 'null']];
        $date = ['type' => ['string', 'null'], 'format' => 'date'];
        $dateTime = ['type' => ['string', 'null'], 'format' => 'date-time'];

        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'is_flagship' => $boolean,
                'is_kelompok' => $boolean,
                'id_jenis_aktivitas' => $integer,
                'id_prodi' => $integer,
                'id_tahun_akademik' => $integer,
                'jenis_aktivitas' => $string,
                'prodi' => $string,
                'tahun_akademik' => $string,
                'judul' => $string,
                'keterangan' => $string,
                'lokasi' => $string,
                'sk_tugas' => $string,
                'tanggal_sk_tugas' => $date,
                'tanggal_mulai' => $date,
                'tanggal_selesai' => $date,
                'id_feeder' => $string,
                'is_approved' => $boolean,
                'status' => $string,
                'datas' => ['type' => ['object', 'array', 'null']],
                'is_mbkm' => $boolean,
                'jenis_anggota' => $string,
                'is_upload' => $boolean,
                'jumlah_personel' => ['type' => 'integer'],
                'jumlah_pembimbing' => ['type' => 'integer'],
                'created_at' => $dateTime,
                'updated_at' => $dateTime,
                'deleted_at' => $dateTime,
            ],
            'additionalProperties' => false,
        ];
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
            'prodi' => $this->resource->prodi?->prodi,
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
