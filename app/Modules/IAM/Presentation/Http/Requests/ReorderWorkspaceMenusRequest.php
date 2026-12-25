<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReorderWorkspaceMenusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.parent_id' => ['nullable', 'integer'],
            'items.*.sort_order' => ['required', 'integer'],
        ];
    }
}
