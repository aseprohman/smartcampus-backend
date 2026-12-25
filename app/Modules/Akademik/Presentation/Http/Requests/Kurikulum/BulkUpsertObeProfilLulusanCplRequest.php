<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeProfilLulusanCplData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertObeProfilLulusanCplRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_obe_profil_lulusan' => ['required', 'integer', Rule::exists('obe_profil_lulusan', 'id')->whereNull('deleted_at')],
            'id_obe_cpl' => ['required', 'array', 'min:1'],
            'id_obe_cpl.*' => ['required', 'integer', 'distinct', Rule::exists('obe_cpl', 'id')->whereNull('deleted_at')],
        ];
    }

    public function toData(): BulkUpsertObeProfilLulusanCplData
    {
        return new BulkUpsertObeProfilLulusanCplData(
            idObeProfilLulusan: (int) $this->validated('id_obe_profil_lulusan'),
            idObeCpl: array_map(
                static fn (mixed $id): int => (int) $id,
                (array) $this->validated('id_obe_cpl', [])
            ),
        );
    }
}
