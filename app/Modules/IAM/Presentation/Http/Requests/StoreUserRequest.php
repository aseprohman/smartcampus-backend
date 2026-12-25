<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\CreateUserData;
use App\Modules\IAM\Application\Services\PasswordPolicyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'password_hash',
        'token_hash',
        'client_secret_hash',
        'client_secret_encrypted',
        'is_system',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizedPayload([
            'username',
            'email',
        ]));
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:64', Rule::unique('iam_users', 'username')->whereNull('deleted_at')],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('iam_users', 'email')->whereNull('deleted_at')],
            'password' => [...app(PasswordPolicyService::class)->passwordRules(required: true), 'max:255'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'locked'])],
            'user_type' => ['sometimes', 'string', 'max:32'],
            'password_policy_id' => ['sometimes', 'nullable', 'integer', Rule::exists('iam_password_policies', 'id')->whereNull('deleted_at')],
            // 'is_assignable' => ['sometimes', 'boolean'],
            // 'must_change_password' => ['sometimes', 'boolean'],
            'metadata' => ['sometimes', 'nullable', 'array'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'distinct', Rule::exists('iam_roles', 'id')->whereNull('deleted_at')],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at'), Rule::unique('iam_users_mapping', 'id_mahasiswa')],
            'id_dosen_staff' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at'), Rule::unique('iam_users_mapping', 'id_dosen_staff')],
            'id_pmb_calon' => ['sometimes', 'nullable', 'integer', Rule::exists('pmb_calon', 'id')->whereNull('deleted_at'), Rule::unique('iam_users_mapping', 'id_pmb_calon')],
            ...$this->prohibitedRules(),
        ];
    }

    public function toData(): CreateUserData
    {
        $validated = $this->validated();

        return new CreateUserData(
            username: (string) $validated['username'],
            email: (string) $validated['email'],
            password: (string) $validated['password'],
            status: $validated['status'] ?? null,
            userType: $validated['user_type'] ?? null,
            passwordPolicyId: $validated['password_policy_id'] ?? null,
            isAssignable: array_key_exists('is_assignable', $validated) ? (bool) $validated['is_assignable'] : null,
            mustChangePassword: array_key_exists('must_change_password', $validated) ? (bool) $validated['must_change_password'] : null,
            metadata: $validated['metadata'] ?? null,
            roleIds: array_values($validated['role_ids'] ?? []),
            mahasiswaId: isset($validated['id_mahasiswa']) ? (int) $validated['id_mahasiswa'] : null,
            dosenStaffId: isset($validated['id_dosen_staff']) ? (int) $validated['id_dosen_staff'] : null,
            pmbCalonId: isset($validated['id_pmb_calon']) ? (int) $validated['id_pmb_calon'] : null,
        );
    }

    private function normalizedPayload(array $keys): array
    {
        $payload = [];

        foreach ($keys as $key) {
            if (! $this->has($key)) {
                continue;
            }

            $value = $this->input($key);

            if (is_string($value)) {
                $payload[$key] = Str::lower(trim($value));
            }
        }

        return $payload;
    }

    private function prohibitedRules(): array
    {
        $rules = [];

        foreach (self::PROHIBITED_FIELDS as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
