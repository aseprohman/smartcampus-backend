<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdatePasswordPolicyData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdatePasswordPolicyRequest extends FormRequest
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
        $passwordPolicyId = (string) $this->route('passwordPolicyId');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', Rule::unique('iam_password_policies', 'code')->ignore($passwordPolicyId, 'id')],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'min_length' => ['sometimes', 'required', 'integer', 'min:4', 'max:255'],
            'max_length' => ['sometimes', 'nullable', 'integer', 'min:4', 'max:255'],
            'require_uppercase' => ['sometimes', 'boolean'],
            'require_lowercase' => ['sometimes', 'boolean'],
            'require_numbers' => ['sometimes', 'boolean'],
            'require_symbols' => ['sometimes', 'boolean'],
            'password_history_count' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'min_age_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],
            'max_age_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3650'],
            'lockout_attempts' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000'],
            'lockout_duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10080'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'disabled'])],
            'is_default' => ['sometimes', 'boolean'],
            'metadata' => ['sometimes', 'array'],
            'id' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'client_secret_encrypted' => ['prohibited'],
            'is_system' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateRanges($validator);
            $this->validateLockoutPair($validator);
            $this->validateDefaultStatus($validator);
        });
    }

    public function toData(): UpdatePasswordPolicyData
    {
        return UpdatePasswordPolicyData::fromArray($this->validated());
    }

    private function validateRanges(Validator $validator): void
    {
        $minLength = $this->input('min_length');
        $maxLength = $this->input('max_length');

        if ($minLength !== null && $maxLength !== null && (int) $maxLength < (int) $minLength) {
            $validator->errors()->add('max_length', 'The max length must be greater than or equal to min length.');
        }

        $minAgeDays = $this->input('min_age_days');
        $maxAgeDays = $this->input('max_age_days');

        if ($minAgeDays !== null && $maxAgeDays !== null && (int) $maxAgeDays < (int) $minAgeDays) {
            $validator->errors()->add('max_age_days', 'The max age days must be greater than or equal to min age days.');
        }
    }

    private function validateLockoutPair(Validator $validator): void
    {
        $lockoutAttempts = $this->input('lockout_attempts');
        $lockoutDurationMinutes = $this->input('lockout_duration_minutes');

        if ((int) ($lockoutAttempts ?? 0) > 0 && (int) ($lockoutDurationMinutes ?? 0) <= 0) {
            $validator->errors()->add('lockout_duration_minutes', 'The lockout duration minutes field is required when lockout attempts is greater than zero.');
        }

        if ((int) ($lockoutDurationMinutes ?? 0) > 0 && (int) ($lockoutAttempts ?? 0) <= 0) {
            $validator->errors()->add('lockout_attempts', 'The lockout attempts field is required when lockout duration minutes is greater than zero.');
        }
    }

    private function validateDefaultStatus(Validator $validator): void
    {
        if ($this->boolean('is_default') && $this->filled('status') && $this->input('status') !== 'active') {
            $validator->errors()->add('status', 'Default password policy must be active.');
        }
    }
}
