<?php

namespace App\Core\Application\Support\Scaffolding;

final class StatusActionClassRenderer
{
    /** @param array<string, mixed> $metadata */
    public function render(array $metadata, string $namespace, string $modelImport): string
    {
        $auditResolverImport = $this->needsAuditActorResolver($metadata)
            ? "use App\\Modules\\IAM\\Application\\Services\\IamAuditActorResolver;\n"
            : '';
        $allowedStatuses = array_map(
            static fn (string $status): string => "        '{$status}',",
            (array) ($metadata['status_values'] ?? []),
        );
        $statusLines = implode("\n", $allowedStatuses);
        $resolverDependency = $this->needsAuditActorResolver($metadata)
            ? '        private IamAuditActorResolver $auditActorResolver,'
            : '';
        $auditAssignment = $this->renderUpdatedByAssignment($metadata);

        return <<<PHP
<?php

namespace {$namespace};

use App\Core\Domain\Contracts\TransactionManagerInterface;
use {$modelImport};
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
{$auditResolverImport}
final readonly class {$metadata['status_action']}
{
    private const ALLOWED_STATUSES = [
{$statusLines}
    ];

    public function __construct(
        private TransactionManagerInterface \$transactions,
{$resolverDependency}
    ) {}

    /**
     * @param array<string, mixed> \$constraints
     */
    public function execute(
        string \$id,
        string \$status,
        ?string \$actorId = null,
        array \$constraints = [],
    ): {$metadata['model']}
    {
        \$status = trim(strtolower(\$status));

        if (! in_array(\$status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException(sprintf('Status [%s] tidak didukung untuk {$metadata['entity']}.', \$status));
        }

        return \$this->transactions->run(function () use (\$id, \$status, \$actorId, \$constraints): {$metadata['model']} {
            \$query = {$metadata['model']}::query()->where('{$metadata['primary_key']}', \$id);

            foreach (\$constraints as \$column => \$value) {
                if (\$value === null || \$value === '') {
                    continue;
                }

                \$query->where((string) \$column, \$value);
            }

            \$model = \$query->first();

            if (! \$model instanceof {$metadata['model']}) {
                throw (new ModelNotFoundException())->setModel({$metadata['model']}::class, [\$id]);
            }

            \$model->status = \$status;
{$auditAssignment}
            \$model->saveOrFail();

            return \$model->refresh();
        });
    }
}
PHP;
    }

    /** @param array<string, mixed> $metadata */
    private function renderUpdatedByAssignment(array $metadata): string
    {
        if (! array_key_exists('updated_by', (array) ($metadata['column_map'] ?? []))) {
            return '';
        }

        $value = $this->needsAuditActorIdResolutionForColumn($metadata, 'updated_by')
            ? "\$this->auditActorResolver->resolve(\$actorId, 'updated_by')"
            : '$actorId';

        return "            \$model->updated_by = {$value};";
    }

    /** @param array<string, mixed> $metadata */
    private function needsAuditActorResolver(array $metadata): bool
    {
        foreach (['created_by', 'updated_by', 'deleted_by'] as $column) {
            if ($this->needsAuditActorIdResolutionForColumn($metadata, $column)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $metadata */
    private function needsAuditActorIdResolutionForColumn(array $metadata, string $column): bool
    {
        $definition = $metadata['column_map'][$column] ?? null;

        return is_array($definition) && in_array(
            strtolower((string) ($definition['type_name'] ?? '')),
            ['int2', 'int4', 'int8', 'integer', 'bigint', 'smallint'],
            true,
        );
    }
}
