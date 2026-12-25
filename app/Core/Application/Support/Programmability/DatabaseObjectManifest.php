<?php

namespace App\Core\Application\Support\Programmability;

use DateTimeImmutable;
use JsonSerializable;

final readonly class DatabaseObjectManifest implements JsonSerializable
{
    /**
     * @param array<int, DatabaseObjectDefinition> $objects
     */
    public function __construct(
        public string $module,
        public ?string $folder,
        public ?string $connection,
        public string $schema,
        public DateTimeImmutable $generatedAt,
        public array $objects,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'module' => $this->module,
            'folder' => $this->folder,
            'connection' => $this->connection,
            'schema' => $this->schema,
            'generated_at' => $this->generatedAt->format(DATE_ATOM),
            'objects' => array_map(
                static fn (DatabaseObjectDefinition $object): array => $object->jsonSerialize(),
                $this->objects
            ),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            module: (string) ($data['module'] ?? ''),
            folder: isset($data['folder']) && $data['folder'] !== '' ? (string) $data['folder'] : null,
            connection: isset($data['connection']) && $data['connection'] !== '' ? (string) $data['connection'] : null,
            schema: (string) ($data['schema'] ?? 'public'),
            generatedAt: new DateTimeImmutable((string) ($data['generated_at'] ?? 'now')),
            objects: array_map(
                static fn (array $object): DatabaseObjectDefinition => DatabaseObjectDefinition::fromArray($object),
                array_values((array) ($data['objects'] ?? []))
            ),
        );
    }
}
