<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\BulkUpsertMahasiswaKonversiNilaiItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertMahasiswaKonversiNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('mahasiswa_konversi_nilai', 'id')],
            'items.*.kode_mk_asal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'items.*.mk_asal' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.sks_asal' => ['sometimes', 'nullable', 'integer'],
            'items.*.nilai_asal' => ['sometimes', 'nullable', 'numeric'],
            'items.*.id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'items.*.nilai' => ['sometimes', 'nullable', 'numeric'],
            'items.*.grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'items.*.sks' => ['sometimes', 'nullable', 'integer'],
            'items.*.nilai_huruf_asal' => ['sometimes', 'nullable', 'string', 'max:3'],
            'items.*.id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.id_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.id_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.is_kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'items.*.id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'items.*.is_upload' => ['sometimes', 'nullable', 'boolean'],
            'items.*.nilai_angka' => ['sometimes', 'nullable', 'integer'],
            'items.*.is_copy' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertMahasiswaKonversiNilaiItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertMahasiswaKonversiNilaiItemData {
                return new BulkUpsertMahasiswaKonversiNilaiItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode_mk_asal' => $item['kode_mk_asal'] ?? null,
                        'mk_asal' => $item['mk_asal'] ?? null,
                        'sks_asal' => $item['sks_asal'] ?? null,
                        'nilai_asal' => $item['nilai_asal'] ?? null,
                        'id_matkul' => $item['id_matkul'] ?? null,
                        'nilai' => $item['nilai'] ?? null,
                        'grade' => $item['grade'] ?? null,
                        'sks' => $item['sks'] ?? null,
                        'nilai_huruf_asal' => $item['nilai_huruf_asal'] ?? null,
                        'id_feeder' => $item['id_feeder'] ?? null,
                        'id_transfer' => $item['id_transfer'] ?? null,
                        'id_konversi_aktivitas' => $item['id_konversi_aktivitas'] ?? null,
                        'id_anggota' => $item['id_anggota'] ?? null,
                        'is_kampus_merdeka' => $item['is_kampus_merdeka'] ?? null,
                        'id_tahun_akademik' => $item['id_tahun_akademik'] ?? null,
                        'is_upload' => $item['is_upload'] ?? null,
                        'nilai_angka' => $item['nilai_angka'] ?? null,
                        'is_copy' => $item['is_copy'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}