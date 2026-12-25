<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeKategoriItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('obe_kategori', 'id')],
            'items.*.kode' => ['sometimes', 'nullable', 'string', 'max:30'],
            'items.*.kategori' => ['sometimes', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<int, BulkUpsertObeKategoriItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeKategoriItemData {
                return new BulkUpsertObeKategoriItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode' => $item['kode'] ?? null,
                        'kategori' => $item['kategori'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}