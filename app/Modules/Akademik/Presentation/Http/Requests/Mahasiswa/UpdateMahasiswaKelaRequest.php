<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Mahasiswa;

use App\Modules\Akademik\Application\DTO\Mahasiswa\UpdateMahasiswaKelaData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateMahasiswaKelaRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // No string normalization rules inferred from schema.

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaKelaId');

        return [
            'kelas' => ['sometimes', 'nullable', 'string', 'max:100'],
            'jumlah' => ['sometimes', 'nullable', 'integer'],
            'id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaKelaData
    {
        return new UpdateMahasiswaKelaData(
            attributes: $this->validated(),
        );
    }
}