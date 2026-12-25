<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Aktivitas\IndexMahasiswaAktivitasLogbookData;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLogbookSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMahasiswaAktivitasLogbookRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa_aktivitas',
        'id_mahasiswa_aktivitas_personel',
        'is_harian',
        'tanggal',
        'sampai',
        'uraian_aktivitas',
        'kendala',
        'notes',
        'is_hadir',
        'alasan_absen',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa_aktivitas_personel' => ['sometimes', 'nullable', 'integer'],
        'tanggal' => ['sometimes', 'nullable', 'date'],
        'sampai' => ['sometimes', 'nullable', 'date'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_harian',
            'search_is_harian',
            'is_hadir',
            'search_is_hadir',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'id_mahasiswa_aktivitas_personel' => ['sometimes', 'nullable', 'integer'],
            'is_harian' => ['sometimes', 'nullable', 'boolean'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'sampai' => ['sometimes', 'nullable', 'date'],
            'uraian_aktivitas' => ['sometimes', 'nullable', 'string', 'max:300'],
            'kendala' => ['sometimes', 'nullable', 'string', 'max:300'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'is_hadir' => ['sometimes', 'nullable', 'boolean'],
            'alasan_absen' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_id_mahasiswa_aktivitas_personel' => ['sometimes', 'nullable', 'integer'],
            'search_is_harian' => ['sometimes', 'nullable', 'boolean'],
            'search_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_sampai' => ['sometimes', 'nullable', 'date'],
            'search_uraian_aktivitas' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_kendala' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_is_hadir' => ['sometimes', 'nullable', 'boolean'],
            'search_alasan_absen' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_from_id_mahasiswa_aktivitas_personel' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa_aktivitas_personel' => ['sometimes', 'nullable', 'integer'],
            'search_from_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_from_sampai' => ['sometimes', 'nullable', 'date'],
            'search_to_sampai' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMahasiswaAktivitasLogbookData
    {
        return new IndexMahasiswaAktivitasLogbookData(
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

        foreach (MahasiswaAktivitasLogbookSearchCatalog::searchableKeys() as $field) {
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
