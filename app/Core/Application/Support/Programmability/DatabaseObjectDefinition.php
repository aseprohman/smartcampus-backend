<?php

namespace App\Core\Application\Support\Programmability;

use JsonSerializable;

final readonly class DatabaseObjectDefinition implements JsonSerializable
{
    /**
     * @param array<int, int> $dependsOn
     * @param array<int, string> $externalDependencies
     */
    public function __construct(
        public int $manifestNumber,
        public string $type,
        public string $schema,
        public string $name,
        public string $identity,
        public string $qualifiedName,
        public string $createSql,
        public string $dropSql,
        public array $dependsOn = [],
        public array $externalDependencies = [],
        public ?string $tableSchema = null,
        public ?string $tableName = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'manifest_number' => $this->manifestNumber,
            'type' => $this->type,
            'schema' => $this->schema,
            'name' => $this->name,
            'identity' => $this->identity,
            'qualified_name' => $this->qualifiedName,
            'create_sql' => $this->createSql,
            'drop_sql' => $this->dropSql,
            'depends_on' => $this->dependsOn,
            'external_dependencies' => $this->externalDependencies,
            'table_schema' => $this->tableSchema,
            'table_name' => $this->tableName,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            manifestNumber: (int) ($data['manifest_number'] ?? 0),
            type: (string) ($data['type'] ?? ''),
            schema: (string) ($data['schema'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            identity: (string) ($data['identity'] ?? ''),
            qualifiedName: (string) ($data['qualified_name'] ?? ''),
            createSql: (string) ($data['create_sql'] ?? ''),
            dropSql: (string) ($data['drop_sql'] ?? ''),
            dependsOn: array_values(array_map('intval', (array) ($data['depends_on'] ?? []))),
            externalDependencies: array_values(array_map(
                static fn (mixed $value): string => (string) $value,
                (array) ($data['external_dependencies'] ?? [])
            )),
            tableSchema: isset($data['table_schema']) ? (string) $data['table_schema'] : null,
            tableName: isset($data['table_name']) ? (string) $data['table_name'] : null,
        );
    }

    public function displayLabel(): string
    {
        if ($this->type === 'trigger') {
            return sprintf(
                '%s %s on %s.%s',
                $this->type,
                $this->qualifiedName,
                $this->tableSchema ?? $this->schema,
                $this->tableName ?? ''
            );
        }

        return sprintf('%s %s', $this->type, $this->qualifiedName);
    }
}
