<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\StartSsoLoginData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StartSsoLoginRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = [
        'id',
        'provider_id',
        'provider',
        'authorization_url',
        'issuer_url',
        'token_url',
        'userinfo_url',
        'jwks_url',
        'client_secret',
        'client_secret_encrypted',
        'client_secret_hash',
        'code_verifier',
        'code_challenge',
        'code_challenge_method',
        'nonce',
        'correlation_id',
        'response_type',
        'scope',
        'scopes',
        'grant_type',
        'metadata',
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'is_system',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['provider_code', 'redirect_uri', 'client_id', 'device_name', 'return_url', 'state'] as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = trim((string) $this->input($field));

            if ($field === 'provider_code') {
                $merge[$field] = $value === '' ? null : strtolower($value);
                continue;
            }

            $merge[$field] = $value === '' ? null : $value;
        }

        if ($this->has('platform')) {
            $platform = strtolower(trim((string) $this->input('platform')));
            $merge['platform'] = $platform === '' ? null : $platform;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'provider_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'state' => ['sometimes', 'nullable', 'string', 'max:255'],
            'redirect_uri' => ['sometimes', 'nullable', 'string', 'max:2048', $this->redirectUriRule('redirect_uri')],
            'client_id' => ['sometimes', 'nullable', 'string', 'max:96'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'platform' => ['sometimes', 'nullable', 'string', Rule::in(['web', 'spa', 'android', 'ios', 'mobile'])],
            'return_url' => ['sometimes', 'nullable', 'string', 'max:2048', $this->redirectUriRule('return_url')],
            ...$this->prohibitedRules(),
        ];
    }

    public function toData(): StartSsoLoginData
    {
        return StartSsoLoginData::fromArray($this->validated());
    }

    private function prohibitedRules(): array
    {
        $rules = [];

        foreach (self::PROHIBITED_FIELDS as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    private function redirectUriRule(string $field): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($field): void {
            if ($value === null || $value === '') {
                return;
            }

            $normalized = trim((string) $value);

            if ($normalized === '') {
                return;
            }

            if (filter_var($normalized, FILTER_VALIDATE_URL) !== false) {
                return;
            }

            if (preg_match('/^[a-z][a-z0-9+.-]*:\/\/.+$/i', $normalized) === 1) {
                return;
            }

            $fail("The {$field} field must be a valid URL or deep link.");
        };
    }
}
