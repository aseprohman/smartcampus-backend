<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitasLogbookResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        $integer = ['type' => ['integer', 'null']];
        $string = ['type' => ['string', 'null']];
        $date = ['type' => ['string', 'null'], 'format' => 'date'];
        $dateTime = ['type' => ['string', 'null'], 'format' => 'date-time'];

        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'id_mahasiswa_aktivitas' => $integer,
                'id_mahasiswa_aktivitas_personel' => $integer,
                'nim' => $string,
                'nama_mahasiswa' => $string,
                'is_harian' => ['type' => ['boolean', 'null']],
                'tanggal' => $date,
                'sampai' => $date,
                'uraian_aktivitas' => $string,
                'kendala' => $string,
                'notes' => $string,
                'is_hadir' => ['type' => ['boolean', 'null']],
                'alasan_absen' => $string,
                'jumlah_dokumentasi' => $integer,
                'created_by' => $string,
                'created_at' => $dateTime,
                'updated_at' => $dateTime,
                'deleted_at' => $dateTime,
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        $personel = $this->resource->mahasiswaAktivitasPersonel;

        return [
            'id' => $this->resource->id,
            'id_mahasiswa_aktivitas' => $personel?->id_mahasiswa_aktivitas,
            'id_mahasiswa_aktivitas_personel' => $this->resource->id_mahasiswa_aktivitas_personel,
            'nim' => $personel?->mahasiswa?->nim,
            'nama_mahasiswa' => $personel?->mahasiswa?->hrBiodata?->nama_lengkap,
            'is_harian' => $this->resource->is_harian,
            'tanggal' => $this->resource->tanggal,
            'sampai' => $this->resource->sampai,
            'uraian_aktivitas' => $this->resource->uraian_aktivitas,
            'kendala' => $this->resource->kendala,
            'notes' => $this->resource->notes,
            'is_hadir' => $this->resource->is_hadir,
            'alasan_absen' => $this->resource->alasan_absen,
            'jumlah_dokumentasi' => $this->resource->dokumentasi_count,
            'created_by' => $this->resource->created_by,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
