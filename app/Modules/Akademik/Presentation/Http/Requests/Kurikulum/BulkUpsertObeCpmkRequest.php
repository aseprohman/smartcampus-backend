<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeCpmkItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeCpmkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('obe_cpmk', 'id')],
            'items.*.id_kurikulum_matkul' => ['sometimes', 'integer', Rule::exists('m_kurikulum_matkul', 'id')->whereNull('deleted_at')],
            'items.*.kode' => ['sometimes', 'string', 'max:30'],
            'items.*.deskripsi' => ['sometimes', 'string', 'max:500'],
            'items.*.indikator' => ['sometimes', 'nullable', 'string', 'max:500'],
            'items.*.bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
            'items.*.urutan' => ['sometimes', 'nullable', 'integer'],
            'items.*.is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertObeCpmkItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeCpmkItemData {
                $attributes = array_filter([
                    'id_kurikulum_matkul' => $item['id_kurikulum_matkul'] ?? null,
                    'kode' => $item['kode'] ?? null,
                    'deskripsi' => $item['deskripsi'] ?? null,
                    'bobot_cpl' => $item['bobot_cpl'] ?? null,
                    'urutan' => $item['urutan'] ?? null,
                    'is_active' => $item['is_active'] ?? null,
                ], static fn (mixed $value): bool => $value !== null);

                if (array_key_exists('indikator', $item)) {
                    $attributes['indikator'] = $item['indikator'];
                }

                return new BulkUpsertObeCpmkItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: $attributes,
                );
            })
            ->values()
            ->all();
    }
}
