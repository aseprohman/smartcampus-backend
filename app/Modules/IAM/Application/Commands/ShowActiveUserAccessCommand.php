<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Console\Command;

final class ShowActiveUserAccessCommand extends Command
{
    protected $signature = 'iam:cache:access
        {username : Username IAM yang active authorization cache-nya ingin ditampilkan}
        {--json : Tampilkan seluruh hasil sebagai JSON}';

    protected $description = 'Tampilkan permission dan route aktif user dari IAM Redis cache setelah authorization berhasil.';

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
            ->select(['id', 'uid', 'username'])
            ->whereRaw('LOWER(username) = ?', [mb_strtolower($username)])
            ->first();

        if (! $user instanceof IamUsers) {
            $this->error(sprintf('User dengan username "%s" tidak ditemukan.', $username));

            return self::FAILURE;
        }

        $access = $this->cacheService->activeAccessFromCache((string) $user->uid);
        $result = [
            'username' => (string) $user->username,
            'uid' => (string) $user->uid,
            ...$access,
            'permission_count' => count($access['permissions']),
            'route_count' => count($access['routes']),
        ];

        if ($this->option('json')) {
            $this->line((string) json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return $access['login_snapshot_cached'] ? self::SUCCESS : self::FAILURE;
        }

        $this->components->twoColumnDetail('Username', $result['username']);
        $this->components->twoColumnDetail('UID', $result['uid']);
        $this->components->twoColumnDetail('Login snapshot', $access['login_snapshot_cached'] ? 'cached' : 'missing');
        $this->components->twoColumnDetail('Route catalog', $access['route_catalog_cached'] ? 'cached' : 'missing');
        $this->components->twoColumnDetail('Cached at', $access['cached_at'] ?? '-');
        $this->components->twoColumnDetail('TTL', $access['ttl'] === null ? '-' : $access['ttl'].' detik');

        if (! $access['login_snapshot_cached']) {
            $this->error('Login snapshot cache belum tersedia. User harus menyelesaikan login/authorization terlebih dahulu.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info(sprintf('Permissions (%d)', count($access['permissions'])));
        $this->table(['Permission'], array_map(
            static fn (string $permission): array => [$permission],
            $access['permissions'],
        ));

        $this->newLine();
        $this->info(sprintf('Accessible routes from cached catalog (%d)', count($access['routes'])));
        $this->table(['Method', 'URI', 'Permission'], array_map(
            static fn (array $route): array => [
                $route['method'],
                $route['uri_pattern'],
                $route['permission_code'],
            ],
            $access['routes'],
        ));

        if (! $access['route_catalog_cached']) {
            $this->warn('Route catalog cache belum tersedia; daftar route kosong tanpa query fallback ke database.');
        }

        return self::SUCCESS;
    }
}
