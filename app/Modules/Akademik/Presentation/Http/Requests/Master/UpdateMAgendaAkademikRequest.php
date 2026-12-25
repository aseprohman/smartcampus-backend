<?php

// Generated baseline customized by backend-builder; reconcile changes before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\UpdateMAgendaAkademikData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateMAgendaAkademikRequest extends FormRequest
{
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
        $entityId = (string) $this->route('mAgendaAkademikId');

        return [
            'agenda_akademik' => ['sometimes', 'string', 'max:100'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'ordering' => ['sometimes', 'nullable', 'integer'],
            'id_kategori_agenda' => ['sometimes', 'nullable', 'integer', Rule::exists('m_kategori_agenda', 'id')->whereNull('deleted_at')],
            'is_active' => ['sometimes', 'boolean'],
            'keycode' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    public function toData(): UpdateMAgendaAkademikData
    {
        return new UpdateMAgendaAkademikData(
            attributes: $this->validated(),
        );
    }
}
