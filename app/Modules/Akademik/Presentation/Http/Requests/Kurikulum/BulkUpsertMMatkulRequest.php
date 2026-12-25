<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertMMatkulItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertMMatkulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')],
            'items.*.kode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'items.*.nama_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.singkatan_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:10'],
            'items.*.nama_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.singkatan_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:10'],
            'items.*.sks_teori' => ['sometimes', 'nullable', 'integer'],
            'items.*.sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'items.*.sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'items.*.is_active' => ['sometimes', 'nullable', 'boolean'],
            'items.*.min_bobot' => ['sometimes', 'nullable', 'numeric'],
            'items.*.id_matkul_sifat' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul_sifat', 'id')->whereNull('deleted_at')],
            'items.*.id_matkul_kelompok' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul_kelompok', 'id')->whereNull('deleted_at')],
            'items.*.id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer', Rule::exists('m_kurikulum_jenis', 'id')->whereNull('deleted_at')],
            'items.*.info' => ['sometimes', 'nullable', 'array'],
            'items.*.sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'items.*.min_ipk' => ['sometimes', 'nullable', 'numeric'],
            'items.*.jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'items.*.semester' => ['sometimes', 'nullable', 'integer'],
            'items.*.ada_sap' => ['sometimes', 'nullable', 'boolean'],
            'items.*.ada_silabus' => ['sometimes', 'nullable', 'boolean'],
            'items.*.ada_bahan_ajar' => ['sometimes', 'nullable', 'boolean'],
            'items.*.ada_acara_praktek' => ['sometimes', 'nullable', 'boolean'],
            'items.*.ada_diktat' => ['sometimes', 'nullable', 'boolean'],
            'items.*.id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.is_change' => ['sometimes', 'nullable', 'boolean'],
            'items.*.id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'items.*.is_wajib' => ['sometimes', 'nullable', 'integer'],
            'items.*.is_matkul_praktikum' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertMMatkulItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertMMatkulItemData {
                return new BulkUpsertMMatkulItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode' => $item['kode'] ?? null,
                        'nama_matkul_ind' => $item['nama_matkul_ind'] ?? null,
                        'singkatan_matkul_ind' => $item['singkatan_matkul_ind'] ?? null,
                        'nama_matkul_eng' => $item['nama_matkul_eng'] ?? null,
                        'singkatan_matkul_eng' => $item['singkatan_matkul_eng'] ?? null,
                        'sks_teori' => $item['sks_teori'] ?? null,
                        'sks_praktikum' => $item['sks_praktikum'] ?? null,
                        'sks_praktikum_lapangan' => $item['sks_praktikum_lapangan'] ?? null,
                        'is_active' => $item['is_active'] ?? null,
                        'min_bobot' => $item['min_bobot'] ?? null,
                        'id_matkul_sifat' => $item['id_matkul_sifat'] ?? null,
                        'id_matkul_kelompok' => $item['id_matkul_kelompok'] ?? null,
                        'id_kurikulum_jenis' => $item['id_kurikulum_jenis'] ?? null,
                        'info' => $item['info'] ?? null,
                        'sks_simulasi' => $item['sks_simulasi'] ?? null,
                        'min_ipk' => $item['min_ipk'] ?? null,
                        'jml_pertemuan' => $item['jml_pertemuan'] ?? null,
                        'semester' => $item['semester'] ?? null,
                        'ada_sap' => $item['ada_sap'] ?? null,
                        'ada_silabus' => $item['ada_silabus'] ?? null,
                        'ada_bahan_ajar' => $item['ada_bahan_ajar'] ?? null,
                        'ada_acara_praktek' => $item['ada_acara_praktek'] ?? null,
                        'ada_diktat' => $item['ada_diktat'] ?? null,
                        'id_feeder' => $item['id_feeder'] ?? null,
                        'is_change' => $item['is_change'] ?? null,
                        'id_prodi' => $item['id_prodi'] ?? null,
                        'is_wajib' => $item['is_wajib'] ?? null,
                        'is_matkul_praktikum' => $item['is_matkul_praktikum'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}