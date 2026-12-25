<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertMKurikulumMatkulItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertMKurikulumMatkulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('m_kurikulum_matkul', 'id')],
            'items.*.id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'items.*.semester' => ['sometimes', 'integer'],
            'items.*.info' => ['sometimes', 'nullable', 'array'],
            'items.*.is_wajib' => ['sometimes', 'nullable', 'boolean'],
            'items.*.is_upload' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertMKurikulumMatkulItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertMKurikulumMatkulItemData {
                return new BulkUpsertMKurikulumMatkulItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_matkul' => $item['id_matkul'] ?? null,
                        'semester' => $item['semester'] ?? null,
                        'info' => $item['info'] ?? null,
                        'is_wajib' => $item['is_wajib'] ?? null,
                        'is_upload' => $item['is_upload'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}