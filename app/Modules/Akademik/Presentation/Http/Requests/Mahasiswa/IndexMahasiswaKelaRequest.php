<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa;

use App\Modules\Akademik\Application\DTO\Mahasiswa\IndexMahasiswaKelaData;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMahasiswaKelaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kelas' => ['sometimes', 'nullable', 'string', 'max:100'],
            'jumlah' => ['sometimes', 'nullable', 'integer'],
            'id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMahasiswaKelaData
    {
        return new IndexMahasiswaKelaData(
            filters: [
            'kelas' => $this->validated('kelas', null),
            'jumlah' => $this->validated('jumlah', null),
            'id_program_kuliah' => $this->validated('id_program_kuliah', null),
            ],
            search: $this->validated('search', null),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by', null),
            sortDirection: $this->validated('sort_direction', null),
        );
    }
}