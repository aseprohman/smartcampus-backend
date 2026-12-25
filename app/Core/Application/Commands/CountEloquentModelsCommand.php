<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\EloquentCounting\EloquentModelCounter;
use Illuminate\Console\Command;
use RuntimeException;

final class CountEloquentModelsCommand extends Command
{
    protected $signature = 'core:module:eloquent:count
        {--json : Tampilkan hasil dalam format JSON}
        {--path= : Path root scan, default ke app/Modules}';

    protected $description = 'Hitung jumlah model Eloquent di repo berdasarkan parsing statis file PHP.';

    public function __construct(
        private readonly EloquentModelCounter $counter,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $path = $this->resolvePath((string) ($this->option('path') ?? ''));
            $total = $this->counter->countInDirectory($path);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ((bool) $this->option('json')) {
            $this->line(json_encode([
                'total' => $total,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info(sprintf('Total Eloquent models: %d', $total));

        return self::SUCCESS;
    }

    private function resolvePath(string $path): string
    {
        $trimmed = trim($path);

        if ($trimmed === '') {
            return app_path('Modules');
        }

        if (str_starts_with($trimmed, DIRECTORY_SEPARATOR)) {
            return $trimmed;
        }

        return base_path($trimmed);
    }
}
