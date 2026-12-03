<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PermissionCatalog;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.users.view');
    }

    public function view(User $user, User $model): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.users.view') || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.users.create');
    }

    public function update(User $user, User $model): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.users.edit');
    }

    public function delete(User $user, User $model): bool
    {
        return PermissionCatalog::userHasPermission($user, 'admin.users.delete') && $user->id !== $model->id;
    }
}
