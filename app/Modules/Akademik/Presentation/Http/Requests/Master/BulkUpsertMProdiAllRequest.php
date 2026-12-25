<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\BulkUpsertMProdiAllItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertMProdiAllRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('m_prodi_all', 'id')],
            'items.*.id_perguruan_tinggi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_perguruan_tinggi', 'id')],
            'items.*.kode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.status' => ['sometimes', 'nullable', 'string', 'max:10'],
            'items.*.id_jenjang_pendidikan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenjang_pendidikan', 'id')->whereNull('deleted_at')],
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
                Rule::unique('m_prodi_all', 'id_feeder'),
            ],
            default => [],
        };
    }

    /**
     * @return array<int, BulkUpsertMProdiAllItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertMProdiAllItemData {
                return new BulkUpsertMProdiAllItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_perguruan_tinggi' => $item['id_perguruan_tinggi'] ?? null,
                        'kode' => $item['kode'] ?? null,
                        'prodi' => $item['prodi'] ?? null,
                        'status' => $item['status'] ?? null,
                        'id_jenjang_pendidikan' => $item['id_jenjang_pendidikan'] ?? null,
                        'id_feeder' => $item['id_feeder'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}