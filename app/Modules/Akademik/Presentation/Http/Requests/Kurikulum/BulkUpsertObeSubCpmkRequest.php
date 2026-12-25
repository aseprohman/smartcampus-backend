<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeSubCpmkItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeSubCpmkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', 'distinct', Rule::exists('obe_sub_cpmk', 'id')->whereNull('deleted_at')],
            'items.*.id_obe_cpmk_cpl' => ['sometimes', 'integer', Rule::exists('obe_cpmk_cpl', 'id')],
            'items.*.kode' => ['sometimes', 'string', 'max:50'],
            'items.*.deskripsi' => ['sometimes', 'string', 'max:500'],
            'items.*.indikator' => ['sometimes', 'nullable', 'string', 'max:500'],
            'items.*.bobot_cpmk' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'items.*.is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertObeSubCpmkItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeSubCpmkItemData {
                $attributes = array_filter([
                    'id_obe_cpmk_cpl' => $item['id_obe_cpmk_cpl'] ?? null,
                    'kode' => $item['kode'] ?? null,
                    'deskripsi' => $item['deskripsi'] ?? null,
                    'indikator' => $item['indikator'] ?? null,
                    'bobot_cpmk' => $item['bobot_cpmk'] ?? null,
                    'is_active' => $item['is_active'] ?? null,
                ], static fn (mixed $value): bool => $value !== null);

                return new BulkUpsertObeSubCpmkItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: $attributes,
                );
            })
            ->values()
            ->all();
    }
}
