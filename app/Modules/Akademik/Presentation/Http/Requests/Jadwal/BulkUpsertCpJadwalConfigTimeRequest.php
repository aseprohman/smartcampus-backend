<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\BulkUpsertCpJadwalConfigTimeItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertCpJadwalConfigTimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('cp_jadwal_config_time', 'id')],
            'items.*.id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'items.*.id_prodi_kelas' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi_kelas', 'id')->whereNull('deleted_at')],
            'items.*.id_hari' => ['sometimes', 'nullable', 'integer', Rule::exists('m_hari', 'id')->whereNull('deleted_at')],
            'items.*.start_time' => ['sometimes', 'nullable'],
            'items.*.end_time' => ['sometimes', 'nullable'],
            'items.*.is_unlisted' => ['sometimes', 'nullable', 'boolean'],
            'items.*.id_ruangan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ruangan', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<int, BulkUpsertCpJadwalConfigTimeItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertCpJadwalConfigTimeItemData {
                return new BulkUpsertCpJadwalConfigTimeItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_prodi' => $item['id_prodi'] ?? null,
                        'id_prodi_kelas' => $item['id_prodi_kelas'] ?? null,
                        'id_hari' => $item['id_hari'] ?? null,
                        'start_time' => $item['start_time'] ?? null,
                        'end_time' => $item['end_time'] ?? null,
                        'is_unlisted' => $item['is_unlisted'] ?? null,
                        'id_ruangan' => $item['id_ruangan'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}