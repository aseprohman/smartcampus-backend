<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IamUsersMapping extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_users_mapping';

    protected $fillable = [
        'id_iam_users',
        'id_mahasiswa',
        'id_dosen_staff',
        'id_pmb_calon',
    ];

    protected static function booted(): void
    {
        $invalidate = static function (self $mapping): void {
            $userIds = array_unique(array_filter([
                trim((string) $mapping->id_iam_users),
                trim((string) $mapping->getOriginal('id_iam_users')),
            ], static fn (string $userId): bool => $userId !== ''));

            foreach ($userIds as $userId) {
                app(IamCacheService::class)->invalidateUser($userId);
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'id_iam_users' => 'integer',
            'id_mahasiswa' => 'integer',
            'id_dosen_staff' => 'integer',
            'id_pmb_calon' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa');
    }

    public function dosenStaff(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen_staff');
    }

    public function pmbCalon(): BelongsTo
    {
        return $this->belongsTo(PmbCalon::class, 'id_pmb_calon');
    }
}
