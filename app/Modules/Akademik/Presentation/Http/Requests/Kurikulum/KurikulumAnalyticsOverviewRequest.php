<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class KurikulumAnalyticsOverviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_prodi' => ['sometimes', 'nullable', 'integer', 'min:1', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_kurikulum' => ['sometimes', 'nullable', 'integer', 'min:1', Rule::exists('m_kurikulum', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', 'min:1', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'course_limit' => ['sometimes', 'integer', 'min:5', 'max:100'],
        ];
    }

    /**
     * @return array{id_prodi: int|null, id_kurikulum: int|null, id_tahun_akademik: int|null, course_limit: int}
     */
    public function toFilters(): array
    {
        return [
            'id_prodi' => $this->integerOrNull('id_prodi'),
            'id_kurikulum' => $this->integerOrNull('id_kurikulum'),
            'id_tahun_akademik' => $this->integerOrNull('id_tahun_akademik'),
            'course_limit' => (int) $this->validated('course_limit', 25),
        ];
    }

    private function integerOrNull(string $key): ?int
    {
        $value = $this->validated($key);

        return $value === null || $value === '' ? null : (int) $value;
    }
}
