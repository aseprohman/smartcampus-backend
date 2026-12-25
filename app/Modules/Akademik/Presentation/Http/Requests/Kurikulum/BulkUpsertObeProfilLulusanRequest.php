<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeProfilLulusanItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeProfilLulusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('obe_profil_lulusan', 'id')],
            'items.*.kode' => ['sometimes', 'string', 'max:30'],
            'items.*.profil_lulusan' => ['sometimes', 'string', 'max:200'],
            'items.*.deskripsi' => ['sometimes', 'nullable', 'string'],
            'items.*.is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertObeProfilLulusanItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeProfilLulusanItemData {
                return new BulkUpsertObeProfilLulusanItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode' => $item['kode'] ?? null,
                        'profil_lulusan' => $item['profil_lulusan'] ?? null,
                        'deskripsi' => $item['deskripsi'] ?? null,
                        'is_active' => $item['is_active'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}