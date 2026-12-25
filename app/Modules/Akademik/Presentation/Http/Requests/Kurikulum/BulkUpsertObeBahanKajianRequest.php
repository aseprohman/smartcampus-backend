<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeBahanKajianItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeBahanKajianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('obe_bahan_kajian', 'id')],
            'items.*.kode' => ['sometimes', 'string', 'max:30'],
            'items.*.nama_bahan_kajian' => ['sometimes', 'string', 'max:200'],
            'items.*.deskripsi' => ['sometimes', 'nullable', 'string'],
            'items.*.kelompok' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.id_file' => ['sometimes', 'nullable', 'integer', Rule::exists('file', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<int, BulkUpsertObeBahanKajianItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeBahanKajianItemData {
                return new BulkUpsertObeBahanKajianItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode' => $item['kode'] ?? null,
                        'nama_bahan_kajian' => $item['nama_bahan_kajian'] ?? null,
                        'deskripsi' => $item['deskripsi'] ?? null,
                        'kelompok' => $item['kelompok'] ?? null,
                        'id_file' => $item['id_file'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}