<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsersMapping;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class IamUserMappingSynchronizer
{
    /** @param Collection<int, IamRoles> $roles */
    public function sync(IamUsers $user, Collection $roles, ?int $mahasiswaId, ?int $dosenStaffId, ?int $pmbCalonId): void
    {
        $existing = $user->mapping()->first();
        $mahasiswaId ??= $existing?->id_mahasiswa;
        $dosenStaffId ??= $existing?->id_dosen_staff;
        $pmbCalonId ??= $existing?->id_pmb_calon;
        $codes = $roles->pluck('code')->map(static fn ($code): string => strtolower(trim((string) $code)));
        $requiresMahasiswa = $codes->contains('student');
        $requiresDosenStaff = $codes->contains('lecturer') || $codes->contains('staff');
        $requiresPmbCalon = $codes->contains('pmb');

        $errors = [];
        if ($requiresMahasiswa && ! $mahasiswaId) {
            $errors['id_mahasiswa'] = ['Mahasiswa wajib dipilih untuk role student.'];
        }
        if ($requiresDosenStaff && ! $dosenStaffId) {
            $errors['id_dosen_staff'] = ['Dosen/staff wajib dipilih untuk role lecturer atau staff.'];
        }
        if ($requiresPmbCalon && ! $pmbCalonId) {
            $errors['id_pmb_calon'] = ['Calon mahasiswa wajib dipilih untuk role pmb.'];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if (! $requiresMahasiswa && ! $requiresDosenStaff && ! $requiresPmbCalon) {
            IamUsersMapping::query()->where('id_iam_users', $user->getKey())->delete();

            return;
        }

        IamUsersMapping::query()->updateOrCreate(
            ['id_iam_users' => $user->getKey()],
            [
                'id_mahasiswa' => $requiresMahasiswa ? $mahasiswaId : null,
                'id_dosen_staff' => $requiresDosenStaff ? $dosenStaffId : null,
                'id_pmb_calon' => $requiresPmbCalon ? $pmbCalonId : null,
            ],
        );
    }
}
