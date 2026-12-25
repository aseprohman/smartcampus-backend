<?php

namespace Tests\Support;

use App\Core\Application\Support\Programmability\DatabaseObjectDefinition;
use App\Core\Application\Support\Programmability\DatabaseObjectIntrospectorInterface;

final class FakeDatabaseObjectIntrospector implements DatabaseObjectIntrospectorInterface
{
    /**
     * @param array<int, string> $types
     * @return array<int, DatabaseObjectDefinition>
     */
    public function inspectOrdered(?string $connection, string $schema, array $types): array
    {
        $allowed = array_fill_keys($types, true);
        $objects = [
            new DatabaseObjectDefinition(
                manifestNumber: 1,
                type: 'function',
                schema: $schema,
                name: 'fn_base_helper',
                identity: $schema.'.fn_base_helper()',
                qualifiedName: $schema.'.fn_base_helper()',
                createSql: "CREATE OR REPLACE FUNCTION {$schema}.fn_base_helper()\n RETURNS integer\n LANGUAGE plpgsql\nAS \$function$\nBEGIN\n    RETURN 1;\nEND;\n\$function$;",
                dropSql: "DROP FUNCTION IF EXISTS {$schema}.fn_base_helper();",
                dependsOn: [],
                externalDependencies: [],
            ),
            new DatabaseObjectDefinition(
                manifestNumber: 2,
                type: 'procedure',
                schema: $schema,
                name: 'sp_sync_helper',
                identity: $schema.'.sp_sync_helper()',
                qualifiedName: $schema.'.sp_sync_helper()',
                createSql: "CREATE OR REPLACE PROCEDURE {$schema}.sp_sync_helper()\n LANGUAGE plpgsql\nAS \$procedure$\nBEGIN\n    PERFORM {$schema}.fn_base_helper();\nEND;\n\$procedure$;",
                dropSql: "DROP PROCEDURE IF EXISTS {$schema}.sp_sync_helper();",
                dependsOn: [1],
                externalDependencies: [$schema.'.vw_external_helper'],
            ),
            new DatabaseObjectDefinition(
                manifestNumber: 3,
                type: 'trigger',
                schema: $schema,
                name: 'trg_sync_helper',
                identity: $schema.'.trg_sync_helper',
                qualifiedName: $schema.'.trg_sync_helper',
                createSql: "DROP TRIGGER IF EXISTS trg_sync_helper ON {$schema}.sample_table;\nCREATE TRIGGER trg_sync_helper AFTER INSERT ON {$schema}.sample_table FOR EACH ROW EXECUTE FUNCTION {$schema}.fn_base_helper();",
                dropSql: "DROP TRIGGER IF EXISTS trg_sync_helper ON {$schema}.sample_table;",
                dependsOn: [1],
                externalDependencies: [$schema.'.sample_table'],
                tableSchema: $schema,
                tableName: 'sample_table',
            ),
        ];

        return array_values(array_filter(
            $objects,
            static fn (DatabaseObjectDefinition $object): bool => isset($allowed[$object->type])
        ));
    }
}
