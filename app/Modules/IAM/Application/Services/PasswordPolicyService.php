<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Validation\Rules\Password;

final class PasswordPolicyService
{
    /**
     * @return array<int, mixed>
     */
    public function passwordRules(bool $required = true): array
    {
        $rule = Password::min((int) config('iam.password_min_length', 8))
            ->letters()
            ->mixedCase()
            ->numbers();

        if ((bool) config('iam.password_require_symbols', false)) {
            $rule = $rule->symbols();
        }

        return [
            $required ? 'required' : 'sometimes',
            'string',
            $rule,
        ];
    }
}
