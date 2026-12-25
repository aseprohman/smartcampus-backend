<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\BulkUpsertMPerguruanTinggiItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertMPerguruanTinggiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('m_perguruan_tinggi', 'id')],
            'items.*.kode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.nama_pt' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.nama_singkat' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ((array) $this->input('items', []) as $index => $item) {
                foreach (['id_feeder'] as $column) {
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
            'id_feeder' => [
                Rule::unique('m_perguruan_tinggi', 'id_feeder'),
            ],
            default => [],
        };
    }

    /**
     * @return array<int, BulkUpsertMPerguruanTinggiItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertMPerguruanTinggiItemData {
                return new BulkUpsertMPerguruanTinggiItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'kode' => $item['kode'] ?? null,
                        'nama_pt' => $item['nama_pt'] ?? null,
                        'nama_singkat' => $item['nama_singkat'] ?? null,
                        'id_feeder' => $item['id_feeder'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}