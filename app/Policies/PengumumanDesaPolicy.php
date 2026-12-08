<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\PengumumanDesa;
use App\Models\User;

class PengumumanDesaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
            RoleName::KETUA_RT->value,
            RoleName::MASYARAKAT->value,
        ]);
    }

    public function view(User $user, PengumumanDesa $pengumuman): bool
    {
        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])) {
            return true;
        }

        if ($pengumuman->tipe === 'semua') {
            return true;
        }

        return $user->rt_id !== null && $pengumuman->rt_id === $user->rt_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleName::KEPALA_DESA->value, RoleName::ADMIN->value]);
    }

    public function update(User $user, PengumumanDesa $pengumuman): bool
    {
        return $user->hasAnyRole([RoleName::KEPALA_DESA->value, RoleName::ADMIN->value]);
    }

    public function delete(User $user, PengumumanDesa $pengumuman): bool
    {
        return $user->hasAnyRole([RoleName::KEPALA_DESA->value, RoleName::ADMIN->value]);
    }
}
