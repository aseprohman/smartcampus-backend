<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\CloneDosenSetingSksData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CloneDosenSetingSksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_tahun_akademik_id' => [
                'required',
                'integer',
                'different:target_tahun_akademik_id',
                Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at'),
            ],
            'target_tahun_akademik_id' => [
                'required',
                'integer',
                Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function toData(): CloneDosenSetingSksData
    {
        return new CloneDosenSetingSksData(
            sourceTahunAkademikId: (int) $this->validated('source_tahun_akademik_id'),
            targetTahunAkademikId: (int) $this->validated('target_tahun_akademik_id'),
        );
    }
}
