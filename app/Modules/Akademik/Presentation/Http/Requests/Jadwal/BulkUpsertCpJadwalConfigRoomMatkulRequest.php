<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\BulkUpsertCpJadwalConfigRoomMatkulItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertCpJadwalConfigRoomMatkulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('cp_jadwal_config_room_matkul', 'id')],
            'items.*.start_time' => ['sometimes', 'nullable'],
            'items.*.end_time' => ['sometimes', 'nullable'],
            'items.*.id_ruangan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ruangan', 'id')->whereNull('deleted_at')],
            'items.*.id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<int, BulkUpsertCpJadwalConfigRoomMatkulItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertCpJadwalConfigRoomMatkulItemData {
                return new BulkUpsertCpJadwalConfigRoomMatkulItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'start_time' => $item['start_time'] ?? null,
                        'end_time' => $item['end_time'] ?? null,
                        'id_ruangan' => $item['id_ruangan'] ?? null,
                        'id_matkul' => $item['id_matkul'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}