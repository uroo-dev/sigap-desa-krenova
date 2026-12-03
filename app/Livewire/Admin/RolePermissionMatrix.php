<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RolePermissionMatrix extends Component
{
    use WithSigapAlerts;

    #[Url(as: 'role')]
    public ?int $selectedRoleId = null;

    public string $moduleSearch = '';

    public string $groupFilter = '';

    /** @var list<string> */
    public array $selectedPermissions = [];

    /** @var list<string> */
    public array $initialPermissions = [];

    public bool $showCreateRoleModal = false;

    public bool $showDeleteRoleModal = false;

    public string $newRoleName = '';

    public function mount(): void
    {
        PermissionCatalog::syncPermissionsAndDefaults();

        $roles = Role::where('guard_name', 'web')->orderBy('id')->get();
        $defaultRole = $roles->firstWhere('name', 'kepala_desa') ?? $roles->first();

        if ($this->selectedRoleId && $roles->contains('id', $this->selectedRoleId)) {
            $this->loadRolePermissions($this->selectedRoleId);
        } elseif ($defaultRole) {
            $this->loadRolePermissions($defaultRole->id);
        }
    }

    public function selectRole(int $roleId): void
    {
        $role = Role::where('guard_name', 'web')->findOrFail($roleId);
        $this->loadRolePermissions($role->id);
    }

    public function togglePermission(string $permission): void
    {
        $role = Role::find($this->selectedRoleId);
        if (! $role || PermissionCatalog::isLockedAdminRole($role)) {
            return;
        }

        if (! in_array($permission, PermissionCatalog::allPermissionNames(), true)) {
            return;
        }

        if (in_array($permission, $this->selectedPermissions, true)) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, [$permission]));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, [$permission])));
        }
        sort($this->selectedPermissions);
    }

    public function toggleModule(string $moduleKey): void
    {
        $role = Role::find($this->selectedRoleId);
        if (! $role || PermissionCatalog::isLockedAdminRole($role)) {
            return;
        }

        $modules = PermissionCatalog::modules();
        if (! isset($modules[$moduleKey])) {
            return;
        }

        $modulePerms = array_values(array_map(
            static fn (array $a): string => $a['name'],
            $modules[$moduleKey]['actions']
        ));

        $allChecked = empty(array_diff($modulePerms, $this->selectedPermissions));
        if ($allChecked) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $modulePerms));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $modulePerms)));
        }
        sort($this->selectedPermissions);
    }

    public function resetUnsavedChanges(): void
    {
        $this->selectedPermissions = $this->initialPermissions;
    }

    public function savePermissions(): void
    {
        $user = Auth::user();
        if (! PermissionCatalog::userHasPermission($user, 'admin.roles.edit')) {
            $this->toastError('Anda tidak memiliki izin mengubah permission matrix.');

            return;
        }

        $role = Role::where('guard_name', 'web')->findOrFail($this->selectedRoleId);

        // Guard keras backend: Role admin dikunci mutlak untuk cegah self-lockout
        if (PermissionCatalog::isLockedAdminRole($role)) {
            $this->toastError('Role Admin Sistem dikunci dan permission-nya tidak dapat diubah.');

            return;
        }

        $validAll = PermissionCatalog::allPermissionNames();
        $before = $role->permissions()->pluck('name')->sort()->values()->all();
        $after = array_values(array_intersect($validAll, $this->selectedPermissions));
        sort($after);

        $added = array_values(array_diff($after, $before));
        $removed = array_values(array_diff($before, $after));

        $role->syncPermissions($after);
        PermissionCatalog::forgetRoleCache($role->id);
        PermissionCatalog::getRolePermissionsCached($role->id);

        activity('rbac')
            ->performedOn($role)
            ->causedBy($user)
            ->withProperties([
                'role' => $role->name,
                'before' => $before,
                'after' => $after,
                'added' => $added,
                'removed' => $removed,
            ])
            ->log("Memperbarui permission matrix role {$role->name}");

        $this->initialPermissions = $after;
        $this->selectedPermissions = $after;

        $this->toastSuccess("Permission role {$role->name} disimpan (+".count($added).' / -'.count($removed).').');
    }

    public function openCreateRoleModal(): void
    {
        $this->resetValidation();
        $this->newRoleName = '';
        $this->showCreateRoleModal = true;
    }

    public function createCustomRole(): void
    {
        $user = Auth::user();
        if (! PermissionCatalog::userHasPermission($user, 'admin.roles.create')) {
            $this->toastError('Anda tidak memiliki izin membuat role baru.');

            return;
        }

        $normalized = Str::slug(trim($this->newRoleName), '_');
        $this->newRoleName = $normalized;

        $this->validate([
            'newRoleName' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z][a-z0-9_]+$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
        ], [
            'newRoleName.required' => 'Nama role wajib diisi.',
            'newRoleName.regex' => 'Nama role hanya boleh huruf kecil, angka, dan underscore.',
            'newRoleName.unique' => 'Nama role tersebut sudah terdaftar.',
        ]);

        $role = Role::create([
            'name' => $normalized,
            'guard_name' => 'web',
        ]);

        PermissionCatalog::forgetRoleCache($role->id);

        activity('rbac')
            ->performedOn($role)
            ->causedBy($user)
            ->withProperties(['role' => $role->name])
            ->log("Membuat role kustom baru: {$role->name}");

        $this->showCreateRoleModal = false;
        $this->newRoleName = '';
        $this->loadRolePermissions($role->id);
        $this->toastSuccess("Role kustom {$role->name} berhasil dibuat.");
    }

    public function confirmDeleteRole(): void
    {
        $role = Role::find($this->selectedRoleId);
        if (! $role || PermissionCatalog::isSystemRole($role)) {
            $this->toastError('Role sistem bawaan tidak dapat dihapus.');

            return;
        }

        $this->showDeleteRoleModal = true;
    }

    public function deleteCustomRole(): void
    {
        $user = Auth::user();
        if (! PermissionCatalog::userHasPermission($user, 'admin.roles.delete')) {
            $this->toastError('Anda tidak memiliki izin menghapus role.');

            return;
        }

        $role = Role::where('guard_name', 'web')->findOrFail($this->selectedRoleId);
        if (PermissionCatalog::isSystemRole($role)) {
            $this->showDeleteRoleModal = false;
            $this->toastError('Role sistem bawaan tidak dapat dihapus.');

            return;
        }

        if ($role->users()->exists()) {
            $this->showDeleteRoleModal = false;
            $this->toastError('Role masih digunakan oleh akun pengguna. Pindahkan pengguna terlebih dahulu.');

            return;
        }

        $roleName = $role->name;
        $roleId = $role->id;

        activity('rbac')
            ->performedOn($role)
            ->causedBy($user)
            ->withProperties(['role' => $roleName])
            ->log("Menghapus role kustom: {$roleName}");

        $role->delete();
        PermissionCatalog::forgetRoleCache($roleId);

        $this->showDeleteRoleModal = false;
        $fallback = Role::where('guard_name', 'web')->first();
        if ($fallback) {
            $this->loadRolePermissions($fallback->id);
        }

        $this->toastSuccess("Role {$roleName} berhasil dihapus.");
    }

    public function closeModals(): void
    {
        $this->showCreateRoleModal = false;
        $this->showDeleteRoleModal = false;
    }

    private function loadRolePermissions(int $roleId): void
    {
        $this->selectedRoleId = $roleId;
        $cached = PermissionCatalog::getRolePermissionsCached($roleId);
        sort($cached);
        $this->initialPermissions = $cached;
        $this->selectedPermissions = $cached;
    }

    public function render(): View
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount(['permissions', 'users'])
            ->orderByRaw("CASE WHEN name = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $selectedRole = $roles->firstWhere('id', $this->selectedRoleId) ?? $roles->first();
        $isLockedAdmin = PermissionCatalog::isLockedAdminRole($selectedRole);
        $isSystemRole = PermissionCatalog::isSystemRole($selectedRole);

        $allModules = PermissionCatalog::modules();
        $groups = array_values(array_unique(array_column($allModules, 'group')));

        $search = strtolower(trim($this->moduleSearch));
        $filteredModules = array_filter($allModules, function (array $module) use ($search): bool {
            if ($this->groupFilter !== '' && $module['group'] !== $this->groupFilter) {
                return false;
            }
            if ($search !== '') {
                return str_contains(strtolower($module['label']), $search)
                    || str_contains(strtolower($module['description']), $search);
            }

            return true;
        });

        $addedPreview = array_values(array_diff($this->selectedPermissions, $this->initialPermissions));
        $removedPreview = array_values(array_diff($this->initialPermissions, $this->selectedPermissions));
        $hasUnsavedChanges = ! $isLockedAdmin && (! empty($addedPreview) || ! empty($removedPreview));

        return view('livewire.admin.role-permission-matrix', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'isLockedAdmin' => $isLockedAdmin,
            'isSystemRole' => $isSystemRole,
            'modules' => $filteredModules,
            'groups' => $groups,
            'hasUnsavedChanges' => $hasUnsavedChanges,
            'addedCount' => count($addedPreview),
            'removedCount' => count($removedPreview),
        ]);
    }
}
