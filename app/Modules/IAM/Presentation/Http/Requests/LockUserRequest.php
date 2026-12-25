<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LockUserRequest extends FormRequest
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
        return $this->prohibitedRules();
    }

    public function toData(): array
    {
        return $this->validated();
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
