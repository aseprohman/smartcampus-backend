<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkSaveKelasNilaiCpmkCplRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_mahasiswa' => [
                'required',
                'integer',
                Rule::exists('mahasiswa', 'id')->whereNull('deleted_at'),
            ],
            'items.*.id_obe_cpmk_cpl' => [
                'required',
                'integer',
                Rule::exists('obe_cpmk_cpl', 'id'),
            ],
            'items.*.nilai' => ['required', 'nullable', 'numeric', 'between:0,100'],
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
