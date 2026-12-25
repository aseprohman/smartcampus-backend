<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkSaveKelasNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_krs_mahasiswa_matkul' => [
                'required',
                'integer',
                Rule::exists('krs_mahasiswa_matkul', 'id')->whereNull('deleted_at'),
                'distinct',
            ],
            'items.*.nilai' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            'items.*.bobot' => ['sometimes', 'nullable', 'numeric', 'between:0,4'],
            'items.*.grade' => ['sometimes', 'nullable', 'string', 'max:3'],
            'items.*.is_lulus' => ['sometimes', 'boolean'],
            'items.*.is_publish' => ['sometimes', 'boolean'],
            'items.*.is_final' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function items(): array
    {
        return (array) $this->validated('items', []);
    }
}
