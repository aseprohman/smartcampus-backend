<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ManageOAuthClientLifecycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
            'id' => ['prohibited'],
            'client_id' => ['prohibited'],
            'client_secret' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'revoked_at' => ['prohibited'],
            'is_system' => ['prohibited'],
        ];
    }

    public function reason(): ?string
    {
        $reason = trim((string) $this->validated('reason', ''));

        return $reason === '' ? null : $reason;
    }
}
