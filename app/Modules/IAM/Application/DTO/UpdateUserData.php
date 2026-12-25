<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateUserData
{
    public function __construct(
        public ?string $username = null,
        public ?string $email = null,
        public ?string $password = null,
        public ?string $status = null,
        public ?string $userType = null,
        public ?string $passwordPolicyId = null,
        public ?bool $isAssignable = null,
        public ?bool $mustChangePassword = null,
        public ?array $metadata = null,
        public ?array $roleIds = null,
        public ?int $mahasiswaId = null,
        public ?int $dosenStaffId = null,
        public ?int $pmbCalonId = null,
    ) {}
}
