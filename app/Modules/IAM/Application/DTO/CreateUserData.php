<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class CreateUserData
{
    public function __construct(
        public string $username,
        public string $email,
        public string $password,
        public ?string $status = null,
        public ?string $userType = null,
        public ?string $passwordPolicyId = null,
        public ?bool $isAssignable = null,
        public ?bool $mustChangePassword = null,
        public ?array $metadata = null,
        public array $roleIds = [],
        public ?int $mahasiswaId = null,
        public ?int $dosenStaffId = null,
        public ?int $pmbCalonId = null,
    ) {}
}
