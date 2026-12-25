<?php

namespace App\Core\Application\Support\Programmability;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PostgresDatabaseObjectIntrospector implements DatabaseObjectIntrospectorInterface
{
    /**
     * @param array<int, string> $types
     * @return array<int, DatabaseObjectDefinition>
     */
    public function inspectOrdered(?string $connection, string $schema, array $types): array
    {
        $types = array_values(array_unique(array_map(
            static fn (string $type): string => strtolower(trim($type)),
            $types
        )));

        $allowedTypes = array_values(array_intersect($types, ['function', 'procedure', 'trigger']));

        if ($allowedTypes === []) {
            throw new RuntimeException('Minimal satu tipe object database yang didukung harus dipilih.');
        }

        $conn = $connection === null || trim($connection) === ''
            ? DB::connection()
            : DB::connection($connection);

        if ($conn->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Library object database tahap ini hanya mendukung koneksi PostgreSQL.');
        }

        $objects = [];

        if (in_array('function', $allowedTypes, true) || in_array('procedure', $allowedTypes, true)) {
            foreach ($conn->select($this->routineSql(), [$schema]) as $row) {
                $type = (string) $row->type;

                if (! in_array($type, $allowedTypes, true)) {
                    continue;
                }

                $identity = sprintf(
                    '%s.%s(%s)',
                    $row->schema_name,
                    $row->name,
                    $row->identity_arguments
                );

                $objects[$this->keyForRoutine((int) $row->oid)] = [
                    'oid' => (int) $row->oid,
                    'type' => $type,
                    'schema' => (string) $row->schema_name,
                    'name' => (string) $row->name,
                    'identity' => $identity,
                    'qualified_name' => $identity,
                    'create_sql' => trim((string) $row->create_sql),
                    'drop_sql' => sprintf(
                        'DROP %s IF EXISTS %s.%s(%s);',
                        $type === 'procedure' ? 'PROCEDURE' : 'FUNCTION',
                        $row->schema_name,
                        $row->name,
                        $row->identity_arguments
                    ),
                    'depends_on_keys' => [],
                    'external_dependencies' => [],
                    'table_schema' => null,
                    'table_name' => null,
                ];
            }
        }

        if (in_array('trigger', $allowedTypes, true)) {
            foreach ($conn->select($this->triggerSql(), [$schema, $schema]) as $row) {
                $qualifiedName = sprintf('%s.%s', $row->schema_name, $row->name);

                $objects[$this->keyForTrigger((int) $row->oid)] = [
                    'oid' => (int) $row->oid,
                    'type' => 'trigger',
                    'schema' => (string) $row->schema_name,
                    'name' => (string) $row->name,
                    'identity' => $qualifiedName,
                    'qualified_name' => $qualifiedName,
                    'create_sql' => $this->normalizeTriggerCreateSql((string) $row->create_sql),
                    'drop_sql' => sprintf(
                        'DROP TRIGGER IF EXISTS %s ON %s.%s;',
                        $row->name,
                        $row->table_schema,
                        $row->table_name
                    ),
                    'depends_on_keys' => [],
                    'external_dependencies' => [sprintf('%s.%s', $row->table_schema, $row->table_name)],
                    'table_schema' => (string) $row->table_schema,
                    'table_name' => (string) $row->table_name,
                    'trigger_function_oid' => (int) $row->trigger_function_oid,
                ];
            }
        }

        $routineKeysByOid = [];
        $triggerKeysByOid = [];

        foreach ($objects as $key => $object) {
            if ($object['type'] === 'trigger') {
                $triggerKeysByOid[$object['oid']] = $key;

                continue;
            }

            $routineKeysByOid[$object['oid']] = $key;
        }

        foreach ($conn->select($this->dependencySql(), [$schema, $schema, $schema]) as $row) {
            $sourceClass = (string) $row->source_class;
            $sourceKey = $sourceClass === 'pg_trigger'
                ? ($triggerKeysByOid[(int) $row->source_oid] ?? null)
                : ($routineKeysByOid[(int) $row->source_oid] ?? null);

            if ($sourceKey === null || ! array_key_exists($sourceKey, $objects)) {
                continue;
            }

            if ((string) $row->dependency_type === 'routine') {
                $targetKey = $routineKeysByOid[(int) $row->target_oid] ?? null;

                if ($targetKey !== null && $targetKey !== $sourceKey) {
                    $objects[$sourceKey]['depends_on_keys'][$targetKey] = true;
                }

                continue;
            }

            $descriptor = trim((string) $row->target_descriptor);

            if ($descriptor !== '') {
                $objects[$sourceKey]['external_dependencies'][$descriptor] = $descriptor;
            }
        }

        foreach ($objects as $key => $object) {
            if ($object['type'] !== 'trigger') {
                continue;
            }

            $targetKey = $routineKeysByOid[$object['trigger_function_oid']] ?? null;

            if ($targetKey !== null) {
                $objects[$key]['depends_on_keys'][$targetKey] = true;
            }
        }

        $orderedKeys = $this->topologicalSort($objects);
        $orderedDefinitions = [];
        $numberByKey = [];
        $manifestNumber = 1;

        foreach ($orderedKeys as $key) {
            $numberByKey[$key] = $manifestNumber++;
        }

        foreach ($orderedKeys as $key) {
            $object = $objects[$key];
            $dependsOn = array_map(
                static fn (string $dependencyKey): int => $numberByKey[$dependencyKey],
                array_values(array_filter(
                    array_keys($object['depends_on_keys']),
                    static fn (string $dependencyKey): bool => array_key_exists($dependencyKey, $numberByKey)
                ))
            );
            sort($dependsOn);
            $externalDependencies = array_values(array_unique(array_values($object['external_dependencies'])));
            sort($externalDependencies);

            $orderedDefinitions[] = new DatabaseObjectDefinition(
                manifestNumber: $numberByKey[$key],
                type: $object['type'],
                schema: $object['schema'],
                name: $object['name'],
                identity: $object['identity'],
                qualifiedName: $object['qualified_name'],
                createSql: $object['create_sql'],
                dropSql: $object['drop_sql'],
                dependsOn: $dependsOn,
                externalDependencies: $externalDependencies,
                tableSchema: $object['table_schema'],
                tableName: $object['table_name'],
            );
        }

        return $orderedDefinitions;
    }

    private function keyForRoutine(int $oid): string
    {
        return 'routine:'.$oid;
    }

    private function keyForTrigger(int $oid): string
    {
        return 'trigger:'.$oid;
    }

    private function normalizeTriggerCreateSql(string $createSql): string
    {
        return rtrim(trim($createSql), ';').';';
    }

    /**
     * @param array<string, array<string, mixed>> $objects
     * @return array<int, string>
     */
    private function topologicalSort(array $objects): array
    {
        $inDegree = [];
        $dependents = [];

        foreach ($objects as $key => $object) {
            $inDegree[$key] = count($object['depends_on_keys']);

            foreach (array_keys($object['depends_on_keys']) as $dependencyKey) {
                $dependents[$dependencyKey][] = $key;
            }
        }

        $queue = array_keys(array_filter($inDegree, static fn (int $degree): bool => $degree === 0));
        sort($queue);
        $ordered = [];

        while ($queue !== []) {
            $key = array_shift($queue);

            if ($key === null) {
                continue;
            }

            $ordered[] = $key;

            foreach ($dependents[$key] ?? [] as $dependentKey) {
                $inDegree[$dependentKey]--;

                if ($inDegree[$dependentKey] === 0) {
                    $queue[] = $dependentKey;
                    sort($queue);
                }
            }
        }

        if (count($ordered) !== count($objects)) {
            throw new RuntimeException('Dependency object database membentuk siklus dan tidak bisa diurutkan.');
        }

        return $ordered;
    }

    private function routineSql(): string
    {
        return <<<'SQL'
select
    p.oid,
    case when p.prokind = 'p' then 'procedure' else 'function' end as type,
    n.nspname as schema_name,
    p.proname as name,
    pg_get_function_identity_arguments(p.oid) as identity_arguments,
    pg_get_functiondef(p.oid) as create_sql
from pg_proc p
join pg_namespace n on n.oid = p.pronamespace
where n.nspname = ?
  and p.prokind in ('f', 'p')
order by n.nspname, p.proname, pg_get_function_identity_arguments(p.oid)
SQL;
    }

    private function triggerSql(): string
    {
        return <<<'SQL'
select
    t.oid,
    tn.nspname as schema_name,
    t.tgname as name,
    tn.nspname as table_schema,
    c.relname as table_name,
    t.tgfoid as trigger_function_oid,
    pg_get_triggerdef(t.oid, true) as create_sql
from pg_trigger t
join pg_class c on c.oid = t.tgrelid
join pg_namespace tn on tn.oid = c.relnamespace
where tn.nspname = ?
  and tn.nspname = ?
  and not t.tgisinternal
order by tn.nspname, t.tgname, tn.nspname, c.relname
SQL;
    }

    private function dependencySql(): string
    {
        return <<<'SQL'
select
    source.class_name as source_class,
    source.objid as source_oid,
    case
        when dep.refclassid = 'pg_proc'::regclass then 'routine'
        else 'external'
    end as dependency_type,
    dep.refobjid as target_oid,
    case
        when dep.refclassid = 'pg_class'::regclass then
            coalesce(ref_ns.nspname, '') || '.' || coalesce(ref_class.relname, '')
        when dep.refclassid = 'pg_type'::regclass then
            coalesce(ref_type_ns.nspname, '') || '.' || coalesce(ref_type.typname, '')
        when dep.refclassid = 'pg_proc'::regclass then
            coalesce(ref_proc_ns.nspname, '') || '.' || coalesce(ref_proc.proname, '') || '(' || pg_get_function_identity_arguments(ref_proc.oid) || ')'
        else ''
    end as target_descriptor
from (
    select 'pg_proc'::text as class_name, p.oid as objid
    from pg_proc p
    join pg_namespace n on n.oid = p.pronamespace
    where n.nspname = ?
      and p.prokind in ('f', 'p')
    union all
    select 'pg_trigger'::text as class_name, t.oid as objid
    from pg_trigger t
    join pg_class c on c.oid = t.tgrelid
    join pg_namespace tn on tn.oid = c.relnamespace
    where tn.nspname = ?
      and tn.nspname = ?
      and not t.tgisinternal
) source
join pg_depend dep
    on dep.objid = source.objid
   and dep.classid = case
       when source.class_name = 'pg_proc' then 'pg_proc'::regclass
       else 'pg_trigger'::regclass
   end
left join pg_class ref_class
    on dep.refclassid = 'pg_class'::regclass
   and ref_class.oid = dep.refobjid
left join pg_namespace ref_ns
    on ref_ns.oid = ref_class.relnamespace
left join pg_proc ref_proc
    on dep.refclassid = 'pg_proc'::regclass
   and ref_proc.oid = dep.refobjid
left join pg_namespace ref_proc_ns
    on ref_proc_ns.oid = ref_proc.pronamespace
left join pg_type ref_type
    on dep.refclassid = 'pg_type'::regclass
   and ref_type.oid = dep.refobjid
left join pg_namespace ref_type_ns
    on ref_type_ns.oid = ref_type.typnamespace
where dep.deptype in ('n', 'a')
SQL;
    }
}
