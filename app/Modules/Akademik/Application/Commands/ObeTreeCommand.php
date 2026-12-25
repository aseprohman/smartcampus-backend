<?php

namespace App\Modules\Akademik\Application\Commands;

use App\Modules\Akademik\Application\Services\Kurikulum\ObeHierarchyTreeBuilder;
use Illuminate\Console\Command;
use JsonException;

final class ObeTreeCommand extends Command
{
    protected $signature = 'akademik:obe-tree {idkurikulum : ID kurikulum yang akan dibangun tree OBE-nya} {--json : Keluarkan hasil dalam format JSON string}';

    protected $description = 'Build tree hierarchy OBE for a kurikulum.';

    public function __construct(
        private readonly ObeHierarchyTreeBuilder $treeBuilder,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $idKurikulum = (int) $this->argument('idkurikulum');
        $isJson = (bool) $this->option('json');

        try {
            $payload = $this->treeBuilder->build($idKurikulum, $isJson);
        } catch (JsonException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (is_string($payload)) {
            $this->line($payload);

            return self::SUCCESS;
        }

        $this->line(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
