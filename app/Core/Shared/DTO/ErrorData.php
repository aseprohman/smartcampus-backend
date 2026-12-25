<?php

namespace App\Core\Shared\DTO;

final readonly class ErrorData
{
    public function __construct(
        public string $message,
        public ?string $code = null,
        public array $errors = [],
        public int $status = 400,
    ) {}

    public function toArray(): array
    {
        return [
            'message' => $this->message,
            'code' => $this->code,
            'errors' => $this->errors,
            'status' => $this->status,
        ];
    }
}
