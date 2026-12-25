<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\SsoCallbackData;
use Illuminate\Foundation\Http\FormRequest;

class SsoCallbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['state', 'code', 'error', 'error_description', 'client_id', 'device_name', 'return_url', 'guard'] as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = trim((string) $this->input($field));
            $merge[$field] = $value === '' ? null : ($field === 'guard' ? strtolower($value) : $value);
        }

        if ($this->has('platform')) {
            $platform = strtolower(trim((string) $this->input('platform')));
            $merge['platform'] = $platform === '' ? null : $platform;
        }

        if ($this->has('remember_me')) {
            $merge['remember_me'] = $this->boolean('remember_me');
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'state' => ['required', 'string', 'max:255'],
            'code' => ['required_without:error', 'nullable', 'string', 'max:4096'],
            'error' => ['sometimes', 'nullable', 'string', 'max:255'],
            'error_description' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'client_id' => ['sometimes', 'nullable', 'string', 'max:96'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'platform' => ['sometimes', 'nullable', 'string', 'in:web,spa,android,ios,mobile'],
            'return_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'guard' => ['sometimes', 'nullable', 'string', 'max:32'],
            'remember_me' => ['sometimes', 'boolean'],
            'access_token' => ['prohibited'],
            'refresh_token' => ['prohibited'],
            'id_token' => ['prohibited'],
            'client_secret' => ['prohibited'],
            'client_secret_encrypted' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'metadata' => ['prohibited'],
        ];
    }

    public function toData(): SsoCallbackData
    {
        return SsoCallbackData::fromArray($this->validated());
    }
}
