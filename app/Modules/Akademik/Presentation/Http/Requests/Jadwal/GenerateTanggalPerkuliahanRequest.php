<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\GenerateTanggalPerkuliahanData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GenerateTanggalPerkuliahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_jadwal' => [
                'bail',
                'nullable',
                'integer',
                'required_without:id_tahun_akademik',
                'prohibits:id_prodi,id_tahun_akademik,id_prodi_kelas',
                Rule::exists('jadwal_kelas_matkul', 'id')->whereNull('deleted_at'),
            ],
            'id_prodi' => [
                'bail',
                'nullable',
                'integer',
                'prohibits:id_jadwal',
                Rule::exists('m_prodi', 'id')->whereNull('deleted_at'),
            ],
            'id_tahun_akademik' => [
                'bail',
                'nullable',
                'integer',
                'required_without:id_jadwal',
                'prohibits:id_jadwal',
                Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at'),
            ],
            'id_prodi_kelas' => [
                'bail',
                'nullable',
                'integer',
                'prohibits:id_jadwal',
                Rule::exists('m_prodi_kelas', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function toData(): GenerateTanggalPerkuliahanData
    {
        return new GenerateTanggalPerkuliahanData(
            jadwalId: $this->integerOrNull('id_jadwal'),
            prodiId: $this->integerOrNull('id_prodi'),
            tahunAkademikId: $this->integerOrNull('id_tahun_akademik'),
            prodiKelasId: $this->integerOrNull('id_prodi_kelas'),
        );
    }

    private function integerOrNull(string $key): ?int
    {
        $value = $this->validated($key);

        return $value === null ? null : (int) $value;
    }
}
