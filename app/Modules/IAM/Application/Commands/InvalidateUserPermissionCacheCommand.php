<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Console\Command;

final class InvalidateUserPermissionCacheCommand extends Command
{
    protected $signature = 'iam:cache:invalidate-user
        {username : Username IAM yang cache permission-nya ingin dihapus}';

    protected $description = 'Invalidate current IAM login snapshot cache by username and remove its current Redis key.';

    public function __construct(
        private readonly IamCacheService $cacheService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $username = trim((string) $this->argument('username'));

        if ($username === '') {
            $this->error('Username wajib diisi.');

            return self::FAILURE;
        }

        $user = IamUsers::query()
            ->withTrashed()
            ->whereRaw('LOWER(username) = ?', [mb_strtolower($username)])
            ->first();

        if (! $user instanceof IamUsers) {
            $this->error(sprintf('User dengan username "%s" tidak ditemukan.', $username));

            return self::FAILURE;
        }

        $deleted = $this->cacheService->deleteCurrentUserPermissionCacheKeys((string) $user->uid);
        $this->cacheService->invalidateUser((string) $user->getKey());

        $summary = [
            'username' => (string) $user->username,
            'uid' => (string) $user->uid,
            'user_id' => (string) $user->getKey(),
            'login_snapshot_key' => $deleted['login_snapshot_key'],
            'login_snapshot_existed' => $deleted['login_snapshot_existed'],
            'login_snapshot_deleted' => $deleted['login_snapshot_deleted'],
            'deleted_key_count' => $deleted['deleted_count'],
            'invalidation_status' => 'snapshot_deleted',
        ];

        $this->line(json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
