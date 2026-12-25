<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class WorkspaceMenuMutationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $workspaceId = $this->route('workspace')?->id;
        $menuId = $this->route('menu')?->id;

        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('iam_workspace_menus', 'id')->where(fn ($query) => $query->where('id_iam_workspaces', $workspaceId)->whereNull('deleted_at'))],
            'code' => ['required', 'string', 'max:96', 'regex:/^[a-z0-9][a-z0-9_-]*$/', Rule::unique('iam_workspace_menus', 'code')->where('id_iam_workspaces', $workspaceId)->whereNull('deleted_at')->ignore($menuId)],
            'label' => ['required', 'string', 'max:150'],
            'item_type' => ['required', Rule::in(['group', 'internal_link', 'external_link', 'divider'])],
            'route_path' => ['nullable', 'required_if:item_type,internal_link', 'prohibited_unless:item_type,internal_link', 'string', 'max:255', 'regex:/^\/(?!\/)/'],
            'external_url' => ['nullable', 'required_if:item_type,external_link', 'prohibited_unless:item_type,external_link', 'url:http,https', 'max:1000'],
            'target' => ['required', Rule::in(['self', 'blank'])],
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['required', 'integer'],
            'required_permission_id' => ['nullable', 'integer', Rule::exists('iam_permissions', 'id')->whereNull('deleted_at')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
