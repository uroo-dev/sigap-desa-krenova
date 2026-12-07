<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;
use App\Support\PermissionCatalog;

class WargaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
            RoleName::KETUA_RT->value,
        ]) || PermissionCatalog::userHasPermission($user, 'admin.warga.view');
    }

    public function view(User $user, Warga $warga): bool
    {
        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])
            || PermissionCatalog::userHasPermission($user, 'admin.warga.view')) {
            return true;
        }

        if ($user->hasRole(RoleName::KETUA_RT->value)) {
            return $user->rt_id !== null && $warga->rt_id === $user->rt_id;
        }

        return $warga->user_id === $user->id;
    }

    public function viewFullNik(User $user, Warga $warga): bool
    {
        if ($warga->user_id !== null && (int) $warga->user_id === (int) $user->id) {
            return true;
        }

        return $user->hasRole(RoleName::ADMIN->value)
            || PermissionCatalog::userHasPermission($user, 'admin.warga.view_nik');
    }

    public function create(User $user): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.warga.create');
    }

    public function update(User $user, Warga $warga): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.warga.edit');
    }

    public function delete(User $user, Warga $warga): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.warga.delete');
    }
}
