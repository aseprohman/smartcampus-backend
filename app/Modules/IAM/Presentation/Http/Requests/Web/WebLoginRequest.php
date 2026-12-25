<?php

namespace App\Modules\IAM\Presentation\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

final class WebLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $identifier = trim((string) $this->input('identifier', ''));

        $this->merge([
            'identifier' => strtolower($identifier),
            'remember' => $this->boolean('remember'),
        ]);
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
