<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

use Illuminate\Validation\Rule;

final class LecturerClassForumRequest extends LecturerKeyRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'class_id' => ['required', 'integer', Rule::exists('jadwal_kelas_matkul', 'id')->whereNull('deleted_at')],
        ];
    }
}
