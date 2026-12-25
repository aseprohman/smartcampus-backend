<?php

declare(strict_types=1);

namespace Superapps\OpenApiGenerator\Support;

final readonly class EndpointDescriptor
{
    /**
     * @param array<string,mixed> $operation
     * @param array<string,mixed> $schemas
     * @param list<string> $warnings
     * @param list<string> $errors
     */
    public function __construct(
        public string $method,
        public string $uri,
        public string $openApiPath,
        public string $controller,
        public string $action,
        public array $operation,
        public array $schemas = [],
        public array $warnings = [],
        public array $errors = [],
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'method' => $this->method,
            'uri' => $this->uri,
            'openapi_path' => $this->openApiPath,
            'controller' => $this->controller,
            'action' => $this->action,
        ];
    }
}
