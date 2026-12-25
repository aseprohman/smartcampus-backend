<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateRoleAccessScopeRulesRequest extends FormRequest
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
        'is_system',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'access_scope_type_ids' => ['required', 'array'],
            'access_scope_type_ids.*' => ['required', 'integer', Rule::exists('iam_access_scope_types', 'id')->whereNull('deleted_at')],
            ...$this->prohibitedRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $scopeTypeIds = [];

            foreach ((array) $this->input('access_scope_type_ids', []) as $index => $scopeTypeId) {
                $scopeTypeId = trim((string) $scopeTypeId);

                if ($scopeTypeId === '') {
                    continue;
                }

                if (in_array($scopeTypeId, $scopeTypeIds, true)) {
                    $validator->errors()->add("access_scope_type_ids.$index", 'Duplicate access_scope_type_id is not allowed.');
                    continue;
                }

                $scopeTypeIds[] = $scopeTypeId;
            }
        });
    }

    /**
     * @return array{access_scope_type_ids: array<int, string>}
     */
    public function toData(): array
    {
        return [
            'access_scope_type_ids' => array_values(array_map(
                static fn (mixed $value): string => trim((string) $value),
                (array) $this->validated('access_scope_type_ids', [])
            )),
        ];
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
