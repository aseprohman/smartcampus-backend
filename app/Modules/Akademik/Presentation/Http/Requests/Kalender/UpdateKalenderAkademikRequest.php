<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kalender;

use App\Core\Shared\Support\FileMimeTypes;
use App\Modules\Akademik\Application\DTO\Kalender\UpdateKalenderAkademikData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class UpdateKalenderAkademikRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'id_tahun_akademik' => ['sometimes', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'id_agenda_akademik' => ['sometimes', 'integer', Rule::exists('m_agenda_akademik', 'id')->whereNull('deleted_at')],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'periode_start' => ['sometimes', 'date'],
            'periode_end' => ['sometimes', 'date', 'after_or_equal:periode_start'],
            'id_file_dokumen' => ['sometimes', 'nullable', 'integer', Rule::exists('file', 'id')->whereNull('deleted_at')],
            'id_file_dokumen_file' => [
                'sometimes',
                'nullable',
                'file',
                'mimes:'.implode(',', [
                    ...FileMimeTypes::DOCUMENTS,
                    ...FileMimeTypes::IMAGES,
                ]),
            ],
        ];
    }

    public function toData(): UpdateKalenderAkademikData
    {
        return new UpdateKalenderAkademikData($this->safe()->except('id_file_dokumen_file'));
    }

    public function idFileDokumenFile(): ?UploadedFile
    {
        return $this->file('id_file_dokumen_file');
    }
}
