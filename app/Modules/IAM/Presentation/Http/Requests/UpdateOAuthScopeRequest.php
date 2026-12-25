<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateOAuthScopeData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOAuthScopeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => is_string($this->input('code')) ? strtolower(trim($this->input('code'))) : $this->input('code'),
            ]);
        }
    }

    public function rules(): array
    {
        $oauthScopeId = (string) $this->route('oauthScopeId');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:96', 'regex:/^[a-z0-9]+(?:[.:_][a-z0-9]+)+$/', Rule::unique('iam_oauth_scopes', 'code')->ignore($oauthScopeId, 'id')],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'disabled'])],
            'is_default' => ['sometimes', 'boolean'],
            'metadata' => ['sometimes', 'array'],
            'id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'is_system' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'client_secret_encrypted' => ['prohibited'],
        ];
    }

    public function toData(): UpdateOAuthScopeData
    {
        return UpdateOAuthScopeData::fromArray($this->validated());
    }
}
