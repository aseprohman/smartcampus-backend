<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Core\Shared\Support\FileMimeTypes;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasLaporanData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class UpdateMahasiswaAktivitasLaporanRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_akhir')) {
            $normalizedIsAkhir = filter_var(
                $this->input('is_akhir'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsAkhir !== null) {
                $this->merge([
                    'is_akhir' => $normalizedIsAkhir,
                ]);
            }
        }

        if ($this->exists('is_approve_mentor')) {
            $normalizedIsApproveMentor = filter_var(
                $this->input('is_approve_mentor'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsApproveMentor !== null) {
                $this->merge([
                    'is_approve_mentor' => $normalizedIsApproveMentor,
                ]);
            }
        }

        if ($this->exists('is_approve_pembimbing')) {
            $normalizedIsApprovePembimbing = filter_var(
                $this->input('is_approve_pembimbing'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsApprovePembimbing !== null) {
                $this->merge([
                    'is_approve_pembimbing' => $normalizedIsApprovePembimbing,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaAktivitasLaporanId');

        return [
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'is_akhir' => ['sometimes', 'nullable', 'boolean'],
            'datas' => ['sometimes', 'nullable', 'array'],
            'id_file_laporan' => ['sometimes', 'nullable', 'integer', Rule::exists('file', 'id')->whereNull('deleted_at')],
            'is_approve_mentor' => ['sometimes', 'nullable', 'boolean'],
            'is_approve_pembimbing' => ['sometimes', 'nullable', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'id_file_laporan_file' => [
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

    public function toData(): UpdateMahasiswaAktivitasLaporanData
    {
        return new UpdateMahasiswaAktivitasLaporanData(
            attributes: array_filter([
                'tanggal' => $this->validated('tanggal', null),
                'is_akhir' => $this->validated('is_akhir', null),
                'datas' => $this->validated('datas', null),
                'id_file_laporan' => $this->validated('id_file_laporan', null),
                'is_approve_mentor' => $this->validated('is_approve_mentor', null),
                'is_approve_pembimbing' => $this->validated('is_approve_pembimbing', null),
                'notes' => $this->validated('notes', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }

    public function idFileLaporanFile(): ?UploadedFile
    {
        return $this->file('id_file_laporan_file');
    }
}
