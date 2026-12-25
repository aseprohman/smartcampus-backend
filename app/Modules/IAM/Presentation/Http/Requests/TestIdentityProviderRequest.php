<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TestIdentityProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->input('code')) ? strtolower(trim($this->input('code'))) : $this->input('code'),
            'type' => is_string($this->input('type')) ? strtolower(trim($this->input('type'))) : $this->input('type'),
        ]);
    }

    public function rules(): array
    {
        return [
            'identity_provider_id' => ['sometimes', 'integer', Rule::exists('iam_identity_providers', 'id')->whereNull('deleted_at')],
            'code' => ['sometimes', 'string', 'max:64'],
            'type' => ['sometimes', 'string', 'max:64'],
            'issuer_url' => ['sometimes', 'nullable', 'string', 'url', 'max:2048'],
            'authorization_url' => ['sometimes', 'nullable', 'string', 'url', 'max:2048'],
            'token_url' => ['sometimes', 'nullable', 'string', 'url', 'max:2048'],
            'userinfo_url' => ['sometimes', 'nullable', 'string', 'url', 'max:2048'],
            'jwks_url' => ['sometimes', 'nullable', 'string', 'url', 'max:2048'],
            'client_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'client_secret' => ['sometimes', 'nullable', 'string', 'max:4096'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'max:128'],
            'attribute_mapping' => ['sometimes', 'array'],
            'metadata' => ['sometimes', 'array'],
            'id' => ['prohibited'],
            'client_secret_encrypted' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'is_system' => ['prohibited'],
        ];
    }

    public function toData(): array
    {
        return $this->validated();
    }
}
