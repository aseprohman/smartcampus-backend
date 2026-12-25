<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use Illuminate\Foundation\Http\FormRequest;

final class PenilaianDashboardOverviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'id_prodi' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'trend_limit' => ['sometimes', 'integer', 'min:4', 'max:12'],
            'risk_limit' => ['sometimes', 'integer', 'min:5', 'max:25'],
        ];
    }

    /**
     * @return array{
     *     id_tahun_akademik: int|null,
     *     id_prodi: int|null,
     *     trend_limit: int,
     *     risk_limit: int
     * }
     */
    public function toFilters(): array
    {
        return [
            'id_tahun_akademik' => $this->integerOrNull('id_tahun_akademik'),
            'id_prodi' => $this->integerOrNull('id_prodi'),
            'trend_limit' => (int) $this->validated('trend_limit', 8),
            'risk_limit' => (int) $this->validated('risk_limit', 12),
        ];
    }

    private function integerOrNull(string $key): ?int
    {
        $value = $this->validated($key);

        return $value === null || $value === '' ? null : (int) $value;
    }
}
