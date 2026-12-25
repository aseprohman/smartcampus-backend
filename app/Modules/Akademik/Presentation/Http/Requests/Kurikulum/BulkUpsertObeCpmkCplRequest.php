<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeCpmkCplItemData;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpl;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class BulkUpsertObeCpmkCplRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required_without_all:mKurikulumId,id_cpl,id_cpmk', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('obe_cpmk_cpl', 'id')],
            'items.*.id_obe_cpmk' => ['sometimes', 'integer', Rule::exists('obe_cpmk', 'id')->whereNull('deleted_at')],
            'items.*.id_obe_cpl' => ['sometimes', 'integer', Rule::exists('obe_cpl', 'id')->whereNull('deleted_at')],
            'items.*.bobot_kontribusi' => ['sometimes', 'numeric'],
            'mKurikulumId' => ['required_without:items', 'integer', Rule::exists('m_kurikulum', 'id')->whereNull('deleted_at')],
            'id_cpl' => ['required_without:items', 'integer', Rule::exists('obe_cpl', 'id')->whereNull('deleted_at')],
            'id_cpmk' => ['required_without:items', 'array', 'min:1'],
            'id_cpmk.*' => ['integer', 'distinct', Rule::exists('obe_cpmk', 'id')->whereNull('deleted_at')],
            'bobot_kontribusi' => ['sometimes', 'numeric'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->usesRelationSyncPayload() || $validator->errors()->isNotEmpty()) {
                return;
            }

            $mKurikulumId = (int) $this->validated('mKurikulumId');
            $cplId = (int) $this->validated('id_cpl');
            $cpmkIds = array_values(array_unique(array_map('intval', (array) $this->validated('id_cpmk', []))));

            $isCplInKurikulum = ObeCpl::query()
                ->whereKey($cplId)
                ->where('id_kurikulum', $mKurikulumId)
                ->exists();

            if (! $isCplInKurikulum) {
                $validator->errors()->add('id_cpl', 'The selected id_cpl is invalid for the specified mKurikulumId.');
            }

            if ($cpmkIds === []) {
                return;
            }

            $matchedCpmkCount = ObeCpmk::query()
                ->whereIn('id', $cpmkIds)
                ->whereHas('kurikulumMatkul', static function ($query) use ($mKurikulumId): void {
                    $query->where('id_kurikulum', $mKurikulumId);
                })
                ->count();

            if ($matchedCpmkCount !== count($cpmkIds)) {
                $validator->errors()->add('id_cpmk', 'One or more id_cpmk values are invalid for the specified mKurikulumId.');
            }
        });
    }

    public function usesRelationSyncPayload(): bool
    {
        return $this->filled('mKurikulumId') || $this->filled('id_cpl') || $this->has('id_cpmk');
    }

    /**
     * @return array<int, BulkUpsertObeCpmkCplItemData>
     */
    public function toData(): array
    {
        if ($this->usesRelationSyncPayload()) {
            $cplId = (int) $this->validated('id_cpl');
            $bobotKontribusi = $this->validated('bobot_kontribusi', 0);

            return collect((array) $this->validated('id_cpmk', []))
                ->map(static function (mixed $cpmkId) use ($cplId, $bobotKontribusi): BulkUpsertObeCpmkCplItemData {
                    return new BulkUpsertObeCpmkCplItemData(
                        id: null,
                        attributes: [
                            'id_obe_cpmk' => (int) $cpmkId,
                            'id_obe_cpl' => $cplId,
                            'bobot_kontribusi' => $bobotKontribusi,
                        ],
                    );
                })
                ->values()
                ->all();
        }

        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertObeCpmkCplItemData {
                return new BulkUpsertObeCpmkCplItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_obe_cpmk' => $item['id_obe_cpmk'] ?? null,
                        'id_obe_cpl' => $item['id_obe_cpl'] ?? null,
                        'bobot_kontribusi' => $item['bobot_kontribusi'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }

    public function relationSyncKurikulumId(): ?int
    {
        if (! $this->usesRelationSyncPayload()) {
            return null;
        }

        return (int) $this->validated('mKurikulumId');
    }

    public function relationSyncCplId(): ?int
    {
        if (! $this->usesRelationSyncPayload()) {
            return null;
        }

        return (int) $this->validated('id_cpl');
    }
}
