<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasLogbookDokumentasiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Core\Shared\Support\FileMimeTypes;
use Illuminate\Http\UploadedFile;


final class UpdateMahasiswaAktivitasLogbookDokumentasiRequest extends FormRequest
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
        $entityId = (string) $this->route('dokumentasiId');

        return [
            'id_file' => ['sometimes', 'nullable', 'integer', Rule::exists('file', 'id')->whereNull('deleted_at')],
            'id_file_file' => [
                'sometimes',
                'nullable',
                'file',
                'mimes:'.implode(',', [
                    ...FileMimeTypes::AUDIO,
                    ...FileMimeTypes::VIDEO,
                    ...FileMimeTypes::DOCUMENTS,
                    ...FileMimeTypes::IMAGES,
                ]),
            ],
            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaAktivitasLogbookDokumentasiData
    {
        return new UpdateMahasiswaAktivitasLogbookDokumentasiData(
            attributes: array_filter([
                'id_file' => $this->validated('id_file', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }

    public function idFileFile(): ?UploadedFile
    {
        return $this->file('id_file_file');
    }
}