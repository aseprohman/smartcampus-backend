<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReplaceRoleWorkspaceMenusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'menu_ids' => ['required', 'array'],
            'menu_ids.*' => ['integer', 'distinct'],
            'default_menu_id' => ['nullable', 'integer'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
