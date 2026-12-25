<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\IndexMahasiswaAktivitasLogbookDokumentasiData;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLogbookDokumentasiSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexMahasiswaAktivitasLogbookDokumentasiRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_mahasiswa_aktivitas_logbook',
        'id_file',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa_aktivitas_logbook' => ['sometimes', 'nullable', 'integer'],
        'id_file' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_mahasiswa_aktivitas_logbook' => ['sometimes', 'nullable', 'integer'],
            'id_file' => ['sometimes', 'nullable', 'integer'],
            'search_id_mahasiswa_aktivitas_logbook' => ['sometimes', 'nullable', 'integer'],
            'search_id_file' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa_aktivitas_logbook' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa_aktivitas_logbook' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_file' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_file' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMahasiswaAktivitasLogbookDokumentasiData
    {
        return new IndexMahasiswaAktivitasLogbookDokumentasiData(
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

        foreach (MahasiswaAktivitasLogbookDokumentasiSearchCatalog::searchableKeys() as $field) {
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