<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use InvalidArgumentException;

final readonly class ResolveLecturerContextService
{
    public function __construct(private LecturerKeyCodec $codec) {}

    /** @throws AuthorizationException */
    public function resolveForAuthenticatedUser(string $lecturerKey, ?Authenticatable $user): int
    {
        $userId = (int) $user?->getAuthIdentifier();
        if ($userId < 1) {
            throw new AuthorizationException('Sesi pengguna tidak valid.');
        }

        try {
            $lecturerId = (int) $this->codec->decrypt($lecturerKey);
        } catch (InvalidArgumentException) {
            throw new AuthorizationException('Lecturer key tidak valid.');
        }

        $mappedLecturerId = IamUsersMapping::query()
            ->where('id_iam_users', $userId)
            ->value('id_dosen_staff');
        if ($mappedLecturerId === null || (int) $mappedLecturerId < 1) {
            throw new AuthorizationException('Akun belum terhubung dengan profil dosen.');
        }
        if ($lecturerId !== (int) $mappedLecturerId) {
            throw new AuthorizationException('Lecturer key tidak valid untuk sesi ini.');
        }

        return $lecturerId;
    }
}
