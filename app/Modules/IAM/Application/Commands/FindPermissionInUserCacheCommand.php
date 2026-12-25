<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Console\Command;

final class FindPermissionInUserCacheCommand extends Command
{
    protected $signature = 'iam:cache:findperm
        {uuid : UID user IAM yang login snapshot cache-nya ingin dicek}
        {permissioncode : Permission code yang ingin dicari di dalam cache}';

    protected $description = 'Cari permission code pada IAM login snapshot cache berdasarkan UID user dan tampilkan metadata cache.';

    public function __construct(
        private readonly IamCacheService $cacheService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $uid = trim((string) $this->argument('uuid'));
        $permissionCode = trim((string) $this->argument('permissioncode'));

        if ($uid === '') {
            $this->error('UUID wajib diisi.');

            return self::FAILURE;
        }

        if ($permissionCode === '') {
            $this->error('Permission code wajib diisi.');

            return self::FAILURE;
        }

        $summary = $this->cacheService->findPermissionInLoginSnapshot($uid, $permissionCode);

        $this->line(json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
