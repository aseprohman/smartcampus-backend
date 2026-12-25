<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class WorkspaceMutationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $workspaceId = $this->route('workspace')?->id;

        return [
            'code' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9][a-z0-9_-]*$/', Rule::unique('iam_workspaces', 'code')->ignore($workspaceId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'base_path' => ['nullable', 'string', 'max:255', 'regex:/^\//'],
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['required', 'integer', 'between:-32768,32767'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
