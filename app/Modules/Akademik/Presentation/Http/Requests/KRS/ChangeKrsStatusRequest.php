<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Application\DTO\KRS\ChangeKrsStatusData;
use Illuminate\Foundation\Http\FormRequest;

final class ChangeKrsStatusRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['notes' => ['required', 'string', 'max:300']];
    }

    public function toData(): ChangeKrsStatusData
    {
        return new ChangeKrsStatusData(trim((string) $this->validated('notes')));
    }
}
