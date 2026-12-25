<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\LoginData;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        $identifierType = $this->resolveIdentifierType();

        $merge['identifier_type'] = $identifierType;

        if ($this->has('identifier')) {
            $identifier = trim((string) $this->input('identifier'));

            $identifier = strtolower($identifier);

            $merge['identifier'] = $identifier;
        }

        foreach (['client_id', 'guard', 'device_name'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : ($field === 'guard' ? strtolower($value) : $value);
            }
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
            'identifier' => ['required', 'string', 'max:255'],
            'identifier_type' => ['required', 'string', 'in:username,email'],
            'password' => ['required', 'string', 'max:4096'],
            'remember_me' => ['sometimes', 'boolean'],
            'client_id' => ['sometimes', 'nullable', 'string', 'max:96'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'platform' => ['sometimes', 'nullable', 'string', 'in:web,spa,android,ios,mobile'],
            'guard' => ['sometimes', 'nullable', 'string', 'max:32'],
            'id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'is_system' => ['prohibited'],
            'metadata' => ['prohibited'],
            'ip_address' => ['prohibited'],
            'user_agent' => ['prohibited'],
            'status' => ['prohibited'],
            'expires_at' => ['prohibited'],
            'revoked_at' => ['prohibited'],
            'last_activity_at' => ['prohibited'],
            'used_at' => ['prohibited'],
            'consumed_at' => ['prohibited'],
            'correlation_id' => ['prohibited'],
            'attempt_count' => ['prohibited'],
            'max_attempts' => ['prohibited'],
            'mfa_method_id' => ['prohibited'],
            'challenge_token' => ['prohibited'],
            'refresh_token' => ['prohibited'],
            'client_secret' => ['prohibited'],
        ];
    }

    public function toData(): LoginData
    {
        return LoginData::fromArray($this->validated());
    }

    private function resolveIdentifierType(): string
    {
        if ($this->has('identifier_type')) {
            $identifierType = strtolower(trim((string) $this->input('identifier_type')));

            return $identifierType !== '' ? $identifierType : 'username';
        }

        $identifier = trim((string) $this->input('identifier', ''));

        if ($identifier !== '' && filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            return 'email';
        }

        return 'username';
    }
}
