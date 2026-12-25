<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Aktivitas\IndexMahasiswaAktivitasLaporanData;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLaporanSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMahasiswaAktivitasLaporanRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa_aktivitas',
        'tanggal',
        'is_akhir',
        'datas',
        'id_file_laporan',
        'is_approve_mentor',
        'is_approve_pembimbing',
        'notes',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
        'tanggal' => ['sometimes', 'nullable', 'date'],
        'id_file_laporan' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_akhir',
            'search_is_akhir',
            'is_approve_mentor',
            'search_is_approve_mentor',
            'is_approve_pembimbing',
            'search_is_approve_pembimbing',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'is_akhir' => ['sometimes', 'nullable', 'boolean'],
            'datas' => ['sometimes', 'nullable', 'array'],
            'id_file_laporan' => ['sometimes', 'nullable', 'integer'],
            'is_approve_mentor' => ['sometimes', 'nullable', 'boolean'],
            'is_approve_pembimbing' => ['sometimes', 'nullable', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_is_akhir' => ['sometimes', 'nullable', 'boolean'],
            'search_datas' => ['sometimes', 'nullable', 'array'],
            'search_id_file_laporan' => ['sometimes', 'nullable', 'integer'],
            'search_is_approve_mentor' => ['sometimes', 'nullable', 'boolean'],
            'search_is_approve_pembimbing' => ['sometimes', 'nullable', 'boolean'],
            'search_notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_from_id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_from_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_from_id_file_laporan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_file_laporan' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMahasiswaAktivitasLaporanData
    {
        return new IndexMahasiswaAktivitasLaporanData(
            filters: $this->resolvedFilters(),
            search: $this->validated('search', null),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by', null),
            sortDirection: $this->validated('sort_direction', $this->validated('sort_order', null)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        $filters = [];

        foreach (self::FILTERABLE_FIELDS as $field) {
            $value = $this->validated($field, null);

            if ($value !== null && $value !== '') {
                $filters[$field] = $value;
            }
        }

        foreach (MahasiswaAktivitasLaporanSearchCatalog::searchableKeys() as $field) {
            $value = $this->validated('search_'.$field, null);

            if ($value !== null && $value !== '' && $value !== []) {
                $filters[$field] = ['search' => $value];
            }
        }

        foreach (array_keys(self::RANGE_FIELD_RULES) as $field) {
            $from = $this->validated('search_from_'.$field, null);
            $to = $this->validated('search_to_'.$field, null);

            if ($from === null && $to === null) {
                continue;
            }

            $filters[$field] = array_filter([
                'from' => $from,
                'to' => $to,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return $filters;
    }
}
