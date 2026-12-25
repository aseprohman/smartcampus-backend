<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Core\Shared\Support\FileMimeTypes;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitasLogbookDokumentasiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class StoreMahasiswaAktivitasLogbookDokumentasiRequest extends FormRequest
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
        return [
            'id_file' => ['sometimes', 'nullable', 'integer', Rule::exists('file', 'id')->whereNull('deleted_at')],
            'id_file_file' => [
                'required_without:id_file',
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

    public function toData(): CreateMahasiswaAktivitasLogbookDokumentasiData
    {
        return new CreateMahasiswaAktivitasLogbookDokumentasiData(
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
