<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\BulkUpsertCpJadwalConfigAvailabilityItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertCpJadwalConfigAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('cp_jadwal_config_availability', 'id')],
            'items.*.id_dosen' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'items.*.id_hari' => ['sometimes', 'nullable', 'integer', Rule::exists('m_hari', 'id')->whereNull('deleted_at')],
            'items.*.start_time' => ['sometimes', 'nullable'],
            'items.*.end_time' => ['sometimes', 'nullable'],
            'items.*.is_available' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, BulkUpsertCpJadwalConfigAvailabilityItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertCpJadwalConfigAvailabilityItemData {
                return new BulkUpsertCpJadwalConfigAvailabilityItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_dosen' => $item['id_dosen'] ?? null,
                        'id_hari' => $item['id_hari'] ?? null,
                        'start_time' => $item['start_time'] ?? null,
                        'end_time' => $item['end_time'] ?? null,
                        'is_available' => $item['is_available'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}