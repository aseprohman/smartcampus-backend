<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Resources\Perwalian;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class VwDosenWaliInformasiResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        $nullableInteger = ['type' => ['integer', 'null']];
        $nullableString = ['type' => ['string', 'null']];

        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'id_dosen' => ['type' => 'integer'],
                'nip' => $nullableString,
                'nidn' => $nullableString,
                'gelar_depan' => $nullableString,
                'gelar_belakang' => $nullableString,
                'nama_dosen' => ['type' => 'string'],
                'nama_panggilan' => $nullableString,
                'tempat_lahir' => $nullableString,
                'tgl_lahir' => ['type' => ['string', 'null'], 'format' => 'date'],
                'gender' => $nullableString,
                'email' => $nullableString,
                'whatsapp' => $nullableString,
                'alamat' => $nullableString,
                'id_photo' => $nullableInteger,
                'photo_url' => $nullableString,
                'status_dosen' => $nullableString,
                'unit_kerja' => $nullableString,
                'jabatan_fungsional' => $nullableString,
                'jumlah_perwalian' => ['type' => 'integer'],
                'jumlah_program_studi' => ['type' => 'integer'],
                'program_studi' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id_prodi' => $nullableInteger,
                            'kode_prodi' => ['type' => 'string'],
                            'nama_prodi' => ['type' => 'string'],
                            'jumlah_mahasiswa' => ['type' => 'integer'],
                            'mahasiswa' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'id_mahasiswa' => ['type' => 'integer'],
                                        'nim' => $nullableString,
                                        'nama_mahasiswa' => ['type' => 'string'],
                                        'id_prodi_kelas' => $nullableInteger,
                                        'prodi_kelas' => $nullableString,
                                        'id_periode_masuk' => $nullableInteger,
                                        'angkatan' => $nullableString,
                                        'id_status_mahasiswa' => $nullableInteger,
                                        'status_mahasiswa' => $nullableString,
                                        'is_active' => ['type' => ['boolean', 'null']],
                                        'id_tahun_akademik_perwalian' => $nullableInteger,
                                        'tahun_akademik_perwalian' => $nullableString,
                                    ],
                                    'required' => [
                                        'id_mahasiswa', 'nim', 'nama_mahasiswa', 'id_prodi_kelas',
                                        'prodi_kelas', 'id_periode_masuk', 'angkatan',
                                        'id_status_mahasiswa', 'status_mahasiswa', 'is_active',
                                        'id_tahun_akademik_perwalian', 'tahun_akademik_perwalian',
                                    ],
                                    'additionalProperties' => false,
                                ],
                            ],
                        ],
                        'required' => [
                            'id_prodi', 'kode_prodi', 'nama_prodi',
                            'jumlah_mahasiswa', 'mahasiswa',
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => [
                'id', 'id_dosen', 'nip', 'nidn', 'gelar_depan', 'gelar_belakang',
                'nama_dosen', 'nama_panggilan', 'tempat_lahir', 'tgl_lahir', 'gender',
                'email', 'whatsapp', 'alamat', 'id_photo', 'photo_url', 'status_dosen',
                'unit_kerja', 'jabatan_fungsional', 'jumlah_perwalian',
                'jumlah_program_studi', 'program_studi',
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_dosen' => $this->resource->id_dosen,
            'nip' => $this->resource->nip,
            'nidn' => $this->resource->nidn,
            'gelar_depan' => $this->resource->gelar_depan,
            'gelar_belakang' => $this->resource->gelar_belakang,
            'nama_dosen' => $this->resource->nama_dosen,
            'nama_panggilan' => $this->resource->nama_panggilan,
            'tempat_lahir' => $this->resource->tempat_lahir,
            'tgl_lahir' => $this->resource->tgl_lahir,
            'gender' => $this->resource->gender,
            'email' => $this->resource->email,
            'whatsapp' => $this->resource->whatsapp,
            'alamat' => $this->resource->alamat,
            'id_photo' => $this->resource->id_photo,
            'photo_url' => $this->resource->photo?->file_preview,
            'status_dosen' => $this->resource->status_dosen,
            'unit_kerja' => $this->resource->unit_kerja,
            'jabatan_fungsional' => $this->resource->jabatan_fungsional,
            'jumlah_perwalian' => $this->resource->jumlah_perwalian,
            'jumlah_program_studi' => $this->resource->jumlah_program_studi,
            'program_studi' => $this->resource->program_studi,

        ];
    }
}
