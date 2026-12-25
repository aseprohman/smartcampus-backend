<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\VerifyMfaData;
use Illuminate\Foundation\Http\FormRequest;

class VerifyMfaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('challenge_token')) {
            $merge['challenge_token'] = trim((string) $this->input('challenge_token'));
        }

        if ($this->has('code')) {
            $merge['code'] = trim((string) $this->input('code'));
        }

        if ($this->has('password')) {
            $merge['password'] = (string) $this->input('password');
        }

        foreach (['client_id', 'guard', 'device_name'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : ($field === 'guard' ? strtolower($value) : $value);
            }
        }

        if ($this->has('remember_me')) {
            $merge['remember_me'] = $this->boolean('remember_me');
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'challenge_token' => ['required', 'string', 'max:2048'],
            'code' => ['required', 'string', 'max:64'],
            'password' => ['sometimes', 'string', 'max:255'],
            'remember_me' => ['sometimes', 'boolean'],
            'client_id' => ['sometimes', 'nullable', 'string', 'max:96'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'guard' => ['sometimes', 'nullable', 'string', 'max:32'],
            'id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'mfa_method_id' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'is_system' => ['prohibited'],
            'metadata' => ['prohibited'],
            'status' => ['prohibited'],
            'attempt_count' => ['prohibited'],
            'max_attempts' => ['prohibited'],
            'issued_at' => ['prohibited'],
            'expires_at' => ['prohibited'],
            'used_at' => ['prohibited'],
            'consumed_at' => ['prohibited'],
            'revoked_at' => ['prohibited'],
            'correlation_id' => ['prohibited'],
            'refresh_token' => ['prohibited'],
            'client_secret' => ['prohibited'],
        ];
    }

    public function toData(): VerifyMfaData
    {
        return VerifyMfaData::fromArray($this->validated());
    }
}
