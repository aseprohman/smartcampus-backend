<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeCplItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeCplRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('obe_cpl', 'id')],
            'items.*.kode' => ['sometimes', 'string', 'max:30'],
            'items.*.id_obe_kategori' => ['sometimes', 'integer', Rule::exists('obe_kategori', 'id')->whereNull('deleted_at')],
            'items.*.deskripsi' => ['sometimes', 'string', 'max:500'],
            'items.*.level_kkni' => ['sometimes', 'nullable', 'integer'],
            'items.*.taksonomi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.urutan' => ['sometimes', 'nullable', 'integer'],
            'items.*.is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertObeCplItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeCplItemData {
                return new BulkUpsertObeCplItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode' => $item['kode'] ?? null,
                        'id_obe_kategori' => $item['id_obe_kategori'] ?? null,
                        'deskripsi' => $item['deskripsi'] ?? null,
                        'level_kkni' => $item['level_kkni'] ?? null,
                        'taksonomi' => $item['taksonomi'] ?? null,
                        'urutan' => $item['urutan'] ?? null,
                        'is_active' => $item['is_active'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}