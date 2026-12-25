<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateAccessScopeTypeData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateAccessScopeTypeRequest extends FormRequest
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
        $accessScopeTypeId = (string) $this->route('accessScopeTypeId');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:_[a-z0-9]+)*$/', Rule::unique('iam_access_scope_types', 'code')->ignore($accessScopeTypeId, 'id')],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'disabled'])],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:32767'],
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

    public function toData(): UpdateAccessScopeTypeData
    {
        return UpdateAccessScopeTypeData::fromArray($this->validated());
    }
}
