<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateOAuthClientData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOAuthClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => is_string($this->input('type')) ? strtolower(trim($this->input('type'))) : $this->input('type'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'type' => ['sometimes', 'required', 'string', 'max:32'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'revoked'])],
            'grant_types' => ['sometimes', 'array'],
            'grant_types.*' => ['string', 'max:64'],
            'redirect_uris' => ['sometimes', 'array'],
            'redirect_uris.*' => ['string', 'url', 'max:2048'],
            'allowed_origins' => ['sometimes', 'array'],
            'allowed_origins.*' => ['string', 'url', 'max:2048'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'max:64'],
            'pkce_required' => ['sometimes', 'boolean'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'metadata' => ['sometimes', 'array'],
            'id' => ['prohibited'],
            'client_id' => ['prohibited'],
            'client_secret' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'revoked_at' => ['prohibited'],
            'is_system' => ['prohibited'],
        ];
    }

    public function toData(): UpdateOAuthClientData
    {
        return UpdateOAuthClientData::fromArray($this->validated());
    }
}
