<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Perwalian;

use App\Modules\Akademik\Domain\Support\Perwalian\VwDosenWaliInformasiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Perwalian\VwDosenWaliInformasiSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DosenRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id',
        'id_dosen',
        'nip',
        'nidn',
        'gelar_depan',
        'gelar_belakang',
        'nama_dosen',
        'nama_panggilan',
        'tempat_lahir',
        'tgl_lahir',
        'gender',
        'email',
        'whatsapp',
        'alamat',
        'id_photo',
        'status_dosen',
        'unit_kerja',
        'jabatan_fungsional',
        'jumlah_perwalian',
        'jumlah_program_studi',
        'program_studi',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'nullable', 'integer'],
            'id_dosen' => ['sometimes', 'nullable', 'integer'],
            'nip' => ['sometimes', 'nullable', 'string', 'max:30'],
            'nidn' => ['sometimes', 'nullable', 'string', 'max:30'],
            'gelar_depan' => ['sometimes', 'nullable', 'string', 'max:20'],
            'gelar_belakang' => ['sometimes', 'nullable', 'string', 'max:20'],
            'nama_dosen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nama_panggilan' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tempat_lahir' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tgl_lahir' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:1'],
            'email' => ['sometimes', 'nullable', 'string', 'max:50'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'alamat' => ['sometimes', 'nullable', 'string', 'max:255'],
            'id_photo' => ['sometimes', 'nullable', 'integer'],
            'status_dosen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'unit_kerja' => ['sometimes', 'nullable', 'string', 'max:100'],
            'jabatan_fungsional' => ['sometimes', 'nullable', 'string', 'max:100'],
            'jumlah_perwalian' => ['sometimes', 'nullable', 'integer'],
            'jumlah_program_studi' => ['sometimes', 'nullable', 'integer'],
            'program_studi' => ['sometimes', 'nullable', 'array'],

            'search_id' => ['sometimes', 'nullable', 'integer'],
            'search_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_nip' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_nidn' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_gelar_depan' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_gelar_belakang' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_nama_dosen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_nama_panggilan' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_tempat_lahir' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_tgl_lahir' => ['sometimes', 'nullable', 'date'],
            'search_gender' => ['sometimes', 'nullable', 'string', 'max:1'],
            'search_email' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_whatsapp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_alamat' => ['sometimes', 'nullable', 'string', 'max:255'],
            'search_id_photo' => ['sometimes', 'nullable', 'integer'],
            'search_status_dosen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_unit_kerja' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_jabatan_fungsional' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_jumlah_perwalian' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_program_studi' => ['sometimes', 'nullable', 'integer'],
            'search_program_studi' => ['sometimes', 'nullable', 'array'],
            'search_from_id' => ['sometimes', 'nullable', 'integer'],
            'search_to_id' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_lahir' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_lahir' => ['sometimes', 'nullable', 'date'],
            'search_from_id_photo' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_photo' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_perwalian' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_perwalian' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_program_studi' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_program_studi' => ['sometimes', 'nullable', 'integer'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwDosenWaliInformasiSortCatalog::sortableKeys())],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toCriteria(): array
    {
        return [
            'filters' => $this->resolvedFilters(),
            'search' => $this->validated('search', null),
            'sort' => $this->resolvedSort(),
            'sort_by' => $this->validated('sort_by', null),
            'sort_direction' => $this->validated('sort_direction', $this->validated('sort_order', null)),
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        $filters = [];

        foreach (self::FILTERABLE_FIELDS as $field) {
            $value = $this->validated($field, null);

            if ($value === null || $value === '') {
                continue;
            }

            $filters[$field] = $value;
        }

        foreach (VwDosenWaliInformasiSearchCatalog::searchableKeys() as $field) {
            $value = $this->validated($this->resolveSearchInputKey($field), null);

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $filters[$field] = ['search' => $value];
        }

        foreach (self::FILTERABLE_FIELDS as $field) {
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

    /**
     * @return array<string, string>
     */
    private function resolvedSort(): array
    {
        $sortBy = $this->validated('sort_by', null);

        if (! is_string($sortBy) || trim($sortBy) === '') {
            return [];
        }

        return [
            trim($sortBy) => strtolower((string) $this->validated('sort_direction', $this->validated('sort_order', 'asc'))) === 'desc'
                ? 'desc'
                : 'asc',
        ];
    }

    private function resolveSearchInputKey(string $field): string
    {
        return str_starts_with($field, 'search_') ? $field : 'search_'.$field;
    }
}
