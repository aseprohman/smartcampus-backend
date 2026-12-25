<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

final class LecturerRpsMutationRequest extends LecturerAcademicRecordRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'id_tahun_akademik' => ['required', 'integer', 'exists:m_tahun_akademik,id'], 'id_kurikulum_matkul' => ['required', 'integer', 'exists:m_kurikulum_matkul,id'], 'document_code' => ['nullable', 'string', 'max:50'], 'description' => ['nullable', 'string', 'max:500'], 'references' => ['nullable', 'array'], 'references.*' => ['string', 'max:500']];
    }
}
