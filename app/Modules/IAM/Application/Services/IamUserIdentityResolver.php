<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final class IamUserIdentityResolver
{
    /** @return array{type:?string,id:int|string|null,nama_lengkap:string,avatar_url:?string} */
    public function resolve(IamUsers $user): array
    {
        $user->loadMissing([
            'profile',
            'mapping.mahasiswa.hrBiodata',
            'mapping.dosenStaff.hrBiodata',
            'mapping.pmbCalon.hrBiodata',
        ]);

        $mapping = $user->mapping;
        foreach ([
            'mahasiswa' => $mapping?->mahasiswa,
            'dosenstaff' => $mapping?->dosenStaff,
            'pmbcalon' => $mapping?->pmbCalon,
        ] as $type => $model) {
            $name = trim((string) ($model?->hrBiodata?->nama_lengkap ?? ''));
            if ($model !== null && $name !== '') {
                return [
                    'type' => $type,
                    'id' => $model->getKey(),
                    'nama_lengkap' => $name,
                    'avatar_url' => $user->profile?->avatar_url,
                ];
            }
        }

        $name = trim((string) ($user->profile?->display_name
            ?? $user->profile?->full_name
            ?? $user->username
            ?? $user->email
            ?? $user->getAuthIdentifier()));

        return [
            'type' => null,
            'id' => null,
            'nama_lengkap' => $name,
            'avatar_url' => $user->profile?->avatar_url,
        ];
    }
}
