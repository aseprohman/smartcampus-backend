<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\BulkUpsertMahasiswaNilaiMatkulItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertMahasiswaNilaiMatkulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('mahasiswa_nilai_matkul', 'id')],
            'items.*.id_mahasiswa' => ['sometimes', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
            'items.*.id_tahun_akademik' => ['sometimes', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'items.*.id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'items.*.nilai' => ['sometimes', 'nullable', 'numeric'],
            'items.*.bobot' => ['sometimes', 'numeric'],
            'items.*.grade' => ['sometimes', 'string', 'max:3'],
            'items.*.is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'items.*.is_publish' => ['sometimes', 'nullable', 'boolean'],
            'items.*.is_final' => ['sometimes', 'nullable', 'boolean'],
            'items.*.semester' => ['sometimes', 'nullable', 'integer'],
            'items.*.id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('krs_mahasiswa_matkul', 'id')->whereNull('deleted_at')],
            'items.*.is_upload' => ['sometimes', 'nullable', 'boolean'],
            'items.*.is_konversi' => ['sometimes', 'nullable', 'boolean'],
            'items.*.id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa_konversi_nilai', 'id')->whereNull('deleted_at')],
            'items.*.is_transfer' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ((array) $this->input('items', []) as $index => $item) {
                foreach (['id_krs_mahasiswa_matkul'] as $column) {
                    if (! array_key_exists($column, $item) || $item[$column] === null || $item[$column] === '') {
                        continue;
                    }

                    $rowId = isset($item['id']) ? trim((string) $item['id']) : null;
                    $rowValidator = validator(
                        ['value' => $item[$column]],
                        ['value' => $this->uniqueRulesFor($column, $rowId)]
                    );

                    if (! $rowValidator->fails()) {
                        continue;
                    }

                    foreach ($rowValidator->errors()->get('value') as $message) {
                        $validator->errors()->add("items.{$index}.{$column}", $message);
                    }
                }
            }
        });
    }

    private function uniqueRulesFor(string $column, ?string $rowId): array
    {
        return match ($column) {
            'id_krs_mahasiswa_matkul' => [
                Rule::unique('mahasiswa_nilai_matkul', 'id_krs_mahasiswa_matkul')->whereNull('deleted_at'),
            ],
            default => [],
        };
    }

    /**
     * @return array<int, BulkUpsertMahasiswaNilaiMatkulItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertMahasiswaNilaiMatkulItemData {
                return new BulkUpsertMahasiswaNilaiMatkulItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_mahasiswa' => $item['id_mahasiswa'] ?? null,
                        'id_tahun_akademik' => $item['id_tahun_akademik'] ?? null,
                        'id_matkul' => $item['id_matkul'] ?? null,
                        'nilai' => $item['nilai'] ?? null,
                        'bobot' => $item['bobot'] ?? null,
                        'grade' => $item['grade'] ?? null,
                        'is_lulus' => $item['is_lulus'] ?? null,
                        'is_publish' => $item['is_publish'] ?? null,
                        'is_final' => $item['is_final'] ?? null,
                        'semester' => $item['semester'] ?? null,
                        'id_krs_mahasiswa_matkul' => $item['id_krs_mahasiswa_matkul'] ?? null,
                        'is_upload' => $item['is_upload'] ?? null,
                        'is_konversi' => $item['is_konversi'] ?? null,
                        'id_mahasiswa_konversi_nilai' => $item['id_mahasiswa_konversi_nilai'] ?? null,
                        'is_transfer' => $item['is_transfer'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}