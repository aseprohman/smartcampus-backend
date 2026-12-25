<?php

namespace App\Core\Application\Support\Programmability;

use DateTimeImmutable;

final readonly class DatabaseObjectListGenerator
{
    public function __construct(
        private DatabaseObjectIntrospectorInterface $introspector,
        private DatabaseObjectPathResolver $pathResolver,
        private DatabaseObjectListWriter $listWriter,
        private DatabaseObjectManifestRepository $manifestRepository,
    ) {}

    /**
     * @param array<int, string> $types
     */
    public function generate(
        string $module,
        ?string $folder,
        ?string $connection,
        string $schema,
        array $types,
        ?string $out = null,
        bool $force = false,
    ): DatabaseObjectListResult {
        $normalizedFolder = $this->pathResolver->normalizeFolder($folder);
        $objects = $this->introspector->inspectOrdered($connection, $schema, $types);

        $manifest = new DatabaseObjectManifest(
            module: $module,
            folder: $normalizedFolder,
            connection: $connection !== null && trim($connection) !== '' ? trim($connection) : null,
            schema: $schema,
            generatedAt: new DateTimeImmutable('now'),
            objects: $objects,
        );

        $baseDirectory = $out !== null && trim($out) !== ''
            ? rtrim(trim($out), '/')
            : $this->pathResolver->programmabilityDirectory($module, $normalizedFolder);

        $textPath = $baseDirectory.'/db_objects_'.$schema.'_ordered.txt';
        $manifestPath = $baseDirectory.'/db_objects_'.$schema.'_ordered.json';

        $this->listWriter->write($manifest, $textPath, $force);
        $this->manifestRepository->write($manifest, $manifestPath, $force);

        return new DatabaseObjectListResult($manifest, $textPath, $manifestPath);
    }
}
