<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateIdentityProviderData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateIdentityProviderRequest extends FormRequest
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
        $providerId = (string) $this->route('id');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('iam_identity_providers', 'code')->ignore($providerId)->whereNull('deleted_at')],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'type' => ['sometimes', 'required', 'string', 'max:64'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'disabled', 'inactive'])],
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
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'is_system' => ['prohibited'],
        ];
    }

    public function toData(): UpdateIdentityProviderData
    {
        return UpdateIdentityProviderData::fromArray($this->validated());
    }
}
