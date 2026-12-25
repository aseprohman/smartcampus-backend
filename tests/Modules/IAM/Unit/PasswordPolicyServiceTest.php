<?php

namespace Tests\Modules\IAM\Unit;

use App\Modules\IAM\Application\Services\PasswordPolicyService;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Rules\Password;

final class PasswordPolicyServiceTest extends IamUnitTestCase
{
    private PasswordPolicyService $service;

    private Factory $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootBaseContainer([
            'iam' => [
                'password_min_length' => 12,
                'password_require_symbols' => false,
            ],
        ]);

        $this->validator = new Factory(new Translator(new ArrayLoader, 'en'));
        $this->container->instance('validator', $this->validator);
        $this->service = new PasswordPolicyService;
    }

    public function test_password_rules_follow_configured_policy(): void
    {
        $rules = $this->service->passwordRules();

        self::assertSame('required', $rules[0]);
        self::assertSame('string', $rules[1]);
        self::assertInstanceOf(Password::class, $rules[2]);

        $valid = $this->validator->make([
            'password' => 'Secret123ABC',
        ], [
            'password' => $rules,
        ]);

        self::assertFalse($valid->fails());

        $invalid = $this->validator->make([
            'password' => 'Secret123',
        ], [
            'password' => $rules,
        ]);

        self::assertTrue($invalid->fails());
    }

    public function test_optional_password_rules_use_sometimes_and_can_require_symbols(): void
    {
        $this->bootBaseContainer([
            'iam' => [
                'password_min_length' => 12,
                'password_require_symbols' => true,
            ],
        ]);

        $this->validator = new Factory(new Translator(new ArrayLoader, 'en'));
        $this->container->instance('validator', $this->validator);
        $this->service = new PasswordPolicyService;

        $rules = $this->service->passwordRules(false);

        self::assertSame('sometimes', $rules[0]);
        self::assertInstanceOf(Password::class, $rules[2]);

        $missing = $this->validator->make([], [
            'password' => $rules,
        ]);
        self::assertFalse($missing->fails());

        $withoutSymbol = $this->validator->make([
            'password' => 'Secret123ABC',
        ], [
            'password' => $rules,
        ]);
        self::assertTrue($withoutSymbol->fails());

        $withSymbol = $this->validator->make([
            'password' => 'Secret123ABC!',
        ], [
            'password' => $rules,
        ]);
        self::assertFalse($withSymbol->fails());
    }
}
