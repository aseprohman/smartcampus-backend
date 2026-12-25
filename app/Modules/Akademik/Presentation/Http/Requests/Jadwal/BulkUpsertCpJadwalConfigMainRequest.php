<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\BulkUpsertCpJadwalConfigMainItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertCpJadwalConfigMainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*' => ['required', 'array'],
            'rows.*.id' => ['required', 'integer', 'distinct', Rule::exists('cp_jadwal_config_main', 'id')],
            'rows.*.value_char' => ['sometimes', 'nullable', 'string', 'max:50'],
            'rows.*.value_int' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:32767'],
            'rows.*.value_bool' => ['sometimes', 'nullable', 'boolean'],
            'rows.*.value_jam' => ['sometimes', 'nullable', 'regex:/^([01]\\d|2[0-3]):[0-5]\\d:[0-5]?\\d$/'],
            'rows.*.value_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<int, BulkUpsertCpJadwalConfigMainItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('rows', []))
            ->map(static function (array $row): BulkUpsertCpJadwalConfigMainItemData {
                if (isset($row['value_jam'])) {
                    [$hour, $minute, $second] = explode(':', (string) $row['value_jam']);
                    $row['value_jam'] = sprintf('%s:%s:%02d', $hour, $minute, (int) $second);
                }

                return new BulkUpsertCpJadwalConfigMainItemData(
                    id: (int) $row['id'],
                    attributes: array_intersect_key($row, array_flip([
                        'value_char',
                        'value_int',
                        'value_bool',
                        'value_jam',
                        'value_date',
                    ])),
                );
            })
            ->values()
            ->all();
    }
}
