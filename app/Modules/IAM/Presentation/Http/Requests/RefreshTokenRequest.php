<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefreshTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('refresh_token')) {
            $merge['refresh_token'] = trim((string) $this->input('refresh_token'));
        }

        if ($this->has('client_id')) {
            $clientId = trim((string) $this->input('client_id'));
            $merge['client_id'] = $clientId === '' ? null : $clientId;
        }

        if ($this->has('guard')) {
            $guard = strtolower(trim((string) $this->input('guard')));
            $merge['guard'] = $guard === '' ? null : $guard;
        }

        if ($this->has('device_name')) {
            $deviceName = trim((string) $this->input('device_name'));
            $merge['device_name'] = $deviceName === '' ? null : $deviceName;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'refresh_token' => ['required', 'string', 'max:2048'],
            'client_id' => ['sometimes', 'nullable', 'string', 'max:96'],
            'guard' => ['sometimes', 'nullable', 'string', 'max:32'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'client_secret' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'is_system' => ['prohibited'],
            'metadata' => ['prohibited'],
            'status' => ['prohibited'],
            'issued_at' => ['prohibited'],
            'expires_at' => ['prohibited'],
            'used_at' => ['prohibited'],
            'consumed_at' => ['prohibited'],
            'revoked_at' => ['prohibited'],
            'correlation_id' => ['prohibited'],
            'access_token_id' => ['prohibited'],
            'family_id' => ['prohibited'],
            'grant_type' => ['prohibited'],
            'scopes' => ['prohibited'],
        ];
    }

    public function toData(): array
    {
        return $this->validated();
    }
}
