<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Application\DTO\KRS\BulkRegisterKrsData;
use Illuminate\Foundation\Http\FormRequest;

final class BulkRegisterKrsRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'id_mahasiswa' => ['required', 'array', 'min:1'],
            'id_mahasiswa.*' => ['required', 'integer', 'distinct', 'exists:mahasiswa,id'],
            'id_jadwal_kelas_matkul' => ['required', 'array', 'min:1'],
            'id_jadwal_kelas_matkul.*' => ['required', 'integer', 'distinct', 'exists:jadwal_kelas_matkul,id'],
        ];
    }

    public function toData(): BulkRegisterKrsData
    {
        return new BulkRegisterKrsData(
            mahasiswaIds: array_map('intval', $this->validated('id_mahasiswa')),
            jadwalKelasMatkulIds: array_map('intval', $this->validated('id_jadwal_kelas_matkul')),
        );
    }
}
