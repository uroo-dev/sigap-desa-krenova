<?php

namespace App\Support;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Katalog terpusat modul, aksi CRUD granular, default per role, serta cache matrix 60 menit.
 */
final class PermissionCatalog
{
    public const CACHE_TTL_SECONDS = 3600;

    /**
     * Role sistem bawaan yang dilindungi agar tidak dapat dihapus.
     *
     * @var list<string>
     */
    public const SYSTEM_ROLES = [
        'admin',
        'kepala_desa',
        'ketua_rt',
        'masyarakat',
    ];

    /**
     * Daftar modul dan permission granular untuk UI Matrix & Proteksi Route.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     icon: string,
     *     group: string,
     *     actions: array<string, array{name: string, label: string}>
     * }>
     */
    public static function modules(): array
    {
        return [
            'admin_dashboard' => [
                'label' => 'Dashboard Admin',
                'description' => 'Ringkasan statistik dan akses masuk ke panel Admin SIGAP.',
                'icon' => 'layout-dashboard',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.dashboard.view', 'label' => 'Lihat'],
                ],
            ],
            'users' => [
                'label' => 'Pengguna & Akun',
                'description' => 'Kelola akun login pengguna, status aktif, dan penetapan wilayah RT.',
                'icon' => 'users',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.users.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.users.create', 'label' => 'Tambah'],
                    'edit' => ['name' => 'admin.users.edit', 'label' => 'Edit'],
                    'delete' => ['name' => 'admin.users.delete', 'label' => 'Hapus'],
                ],
            ],
            'roles' => [
                'label' => 'Role & Permission Matrix',
                'description' => 'Atur peran kustom serta hak akses granular per modul dan aksi.',
                'icon' => 'shield-check',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.roles.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.roles.create', 'label' => 'Tambah Role'],
                    'edit' => ['name' => 'admin.roles.edit', 'label' => 'Ubah Matrix'],
                    'delete' => ['name' => 'admin.roles.delete', 'label' => 'Hapus Role'],
                ],
            ],
            'warga' => [
                'label' => 'Data Masyarakat (SIAK & KK)',
                'description' => 'Data penduduk, Kartu Keluarga, mutasi, impor/ekspor Excel, serta akses NIK.',
                'icon' => 'contact',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.warga.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.warga.create', 'label' => 'Tambah'],
                    'edit' => ['name' => 'admin.warga.edit', 'label' => 'Edit'],
                    'delete' => ['name' => 'admin.warga.delete', 'label' => 'Hapus'],
                    'export' => ['name' => 'admin.warga.export', 'label' => 'Ekspor/Impor'],
                    'view_nik' => ['name' => 'admin.warga.view_nik', 'label' => 'Lihat NIK/KTP'],
                ],
            ],
            'wilayah' => [
                'label' => 'Wilayah & Studio GIS',
                'description' => 'Hierarki Desa/Dusun/RW/RT, editor poligon Leaflet, dan Shapefile.',
                'icon' => 'map-pin',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.wilayah.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.wilayah.create', 'label' => 'Tambah'],
                    'edit' => ['name' => 'admin.wilayah.edit', 'label' => 'Edit'],
                    'delete' => ['name' => 'admin.wilayah.delete', 'label' => 'Hapus'],
                ],
            ],
            'aparatur' => [
                'label' => 'Aparatur Desa',
                'description' => 'Struktur perangkat desa, masa jabatan, dan berkas SK pengangkatan.',
                'icon' => 'badge-check',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.aparatur.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.aparatur.create', 'label' => 'Tambah'],
                    'edit' => ['name' => 'admin.aparatur.edit', 'label' => 'Edit'],
                    'delete' => ['name' => 'admin.aparatur.delete', 'label' => 'Hapus'],
                ],
            ],
            'kategori_laporan' => [
                'label' => 'Kategori Laporan',
                'description' => 'Master kategori pengaduan dan aspirasi masyarakat.',
                'icon' => 'clipboard-list',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.kategori_laporan.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.kategori_laporan.create', 'label' => 'Tambah'],
                    'edit' => ['name' => 'admin.kategori_laporan.edit', 'label' => 'Edit'],
                    'delete' => ['name' => 'admin.kategori_laporan.delete', 'label' => 'Hapus'],
                ],
            ],
            'jenis_surat' => [
                'label' => 'Jenis & Template Surat',
                'description' => 'Konfigurasi layanan surat dan desainer template PDF desa.',
                'icon' => 'file-text',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'view' => ['name' => 'admin.jenis_surat.view', 'label' => 'Lihat'],
                    'create' => ['name' => 'admin.jenis_surat.create', 'label' => 'Tambah'],
                    'edit' => ['name' => 'admin.jenis_surat.edit', 'label' => 'Edit'],
                    'delete' => ['name' => 'admin.jenis_surat.delete', 'label' => 'Hapus'],
                ],
            ],
            'fasilitas' => [
                'label' => 'Fasilitas Desa',
                'description' => 'Direktori dan titik lokasi fasilitas umum desa pada peta.',
                'icon' => 'building-2',
                'group' => 'Panel Admin & Master Data',
                'actions' => [
                    'fasilitas' => ['name' => 'admin.fasilitas.view', 'label' => 'Kelola Fasilitas'],
                ],
            ],
            'monitoring_arsip' => [
                'label' => 'Monitoring & Arsip Surat',
                'description' => 'Pantau laporan seluruh desa, cetak PDF surat, dan arsip administrasi.',
                'icon' => 'archive',
                'group' => 'Monitoring & Arsip Admin',
                'actions' => [
                    'laporan_view' => ['name' => 'admin.laporan.view', 'label' => 'Lihat Laporan'],
                    'laporan_export' => ['name' => 'admin.laporan.export', 'label' => 'Ekspor Laporan'],
                    'surat_view' => ['name' => 'admin.surat.view', 'label' => 'Lihat Surat'],
                    'surat_generate' => ['name' => 'admin.surat.generate', 'label' => 'Cetak/Terbit PDF'],
                ],
            ],
            'sistem_publikasi' => [
                'label' => 'Berita, Log, Backup & Pengaturan',
                'description' => 'Publikasi berita desa, log aktivitas keamanan, backup DB, dan profil desa.',
                'icon' => 'settings',
                'group' => 'Sistem & Publikasi Admin',
                'actions' => [
                    'berita_view' => ['name' => 'admin.berita.view', 'label' => 'Lihat Berita'],
                    'berita_manage' => ['name' => 'admin.berita.manage', 'label' => 'Kelola Berita'],
                    'log_view' => ['name' => 'admin.log.view', 'label' => 'Log Aktivitas'],
                    'backup_manage' => ['name' => 'admin.backup.manage', 'label' => 'Backup Data'],
                    'pengaturan_edit' => ['name' => 'admin.pengaturan.edit', 'label' => 'Pengaturan Desa'],
                ],
            ],
            'portal_kades' => [
                'label' => 'Portal Kepala Desa',
                'description' => 'Hak akses modul eksklusif pada dashboard Kepala Desa.',
                'icon' => 'crown',
                'group' => 'Portal Kepala Desa',
                'actions' => [
                    'dashboard' => ['name' => 'kades.dashboard.view', 'label' => 'Dashboard'],
                    'laporan' => ['name' => 'kades.laporan.view', 'label' => 'Lihat Laporan'],
                    'laporan_verify' => ['name' => 'kades.laporan.verify', 'label' => 'Putus Laporan'],
                    'peninjauan' => ['name' => 'kades.peninjauan.view', 'label' => 'Peninjauan Ulang'],
                    'surat' => ['name' => 'kades.surat.view', 'label' => 'Lihat Surat'],
                    'surat_approve' => ['name' => 'kades.surat.approve', 'label' => 'Setujui/Terbit Surat'],
                    'masyarakat' => ['name' => 'kades.masyarakat.view', 'label' => 'Data Masyarakat'],
                    'statistik' => ['name' => 'kades.statistik.view', 'label' => 'Statistik'],
                    'informasi' => ['name' => 'kades.informasi.view', 'label' => 'Informasi Desa'],
                    'pengumuman_view' => ['name' => 'kades.pengumuman.view', 'label' => 'Lihat Pengumuman'],
                    'pengumuman_create' => ['name' => 'kades.pengumuman.create', 'label' => 'Buat Pengumuman'],
                    'pengumuman_edit' => ['name' => 'kades.pengumuman.edit', 'label' => 'Ubah Pengumuman'],
                    'pengumuman_delete' => ['name' => 'kades.pengumuman.delete', 'label' => 'Hapus Pengumuman'],
                    'notifikasi' => ['name' => 'kades.notifikasi.view', 'label' => 'Notifikasi'],
                    'profil' => ['name' => 'kades.profil.edit', 'label' => 'Profil & TTD'],
                ],
            ],
            'portal_rt' => [
                'label' => 'Portal Ketua RT',
                'description' => 'Hak akses modul pelayanan wilayah pada dashboard Ketua RT.',
                'icon' => 'shield',
                'group' => 'Portal Ketua RT',
                'actions' => [
                    'dashboard' => ['name' => 'rt.dashboard.view', 'label' => 'Dashboard'],
                    'laporan' => ['name' => 'rt.laporan.view', 'label' => 'Laporan Masuk'],
                    'laporan_verify' => ['name' => 'rt.laporan.verify', 'label' => 'Verifikasi/Tangani'],
                    'surat' => ['name' => 'rt.surat.view', 'label' => 'Pengantar Surat'],
                    'surat_approve' => ['name' => 'rt.surat.approve', 'label' => 'Proses Surat'],
                    'warga' => ['name' => 'rt.warga.view', 'label' => 'Warga RT'],
                    'warga_mutasi' => ['name' => 'rt.warga.mutasi', 'label' => 'Catat Mutasi'],
                    'peninjauan' => ['name' => 'rt.peninjauan.view', 'label' => 'Peninjauan Ulang'],
                    'riwayat' => ['name' => 'rt.riwayat.view', 'label' => 'Riwayat'],
                    'notifikasi' => ['name' => 'rt.notifikasi.view', 'label' => 'Notifikasi'],
                    'profil' => ['name' => 'rt.profil.edit', 'label' => 'Profil & TTD'],
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allPermissionNames(): array
    {
        $names = [];
        foreach (self::modules() as $module) {
            foreach ($module['actions'] as $action) {
                $names[] = $action['name'];
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return list<string>
     */
    public static function adminPermissionNames(): array
    {
        return array_values(array_filter(
            self::allPermissionNames(),
            static fn (string $name): bool => str_starts_with($name, 'admin.')
        ));
    }

    /**
     * @return list<string>
     */
    public static function kadesPermissionNames(): array
    {
        return array_values(array_filter(
            self::allPermissionNames(),
            static fn (string $name): bool => str_starts_with($name, 'kades.')
        ));
    }

    /**
     * @return list<string>
     */
    public static function rtPermissionNames(): array
    {
        return array_values(array_filter(
            self::allPermissionNames(),
            static fn (string $name): bool => str_starts_with($name, 'rt.')
        ));
    }

    public static function isLockedAdminRole(?Role $role): bool
    {
        return $role !== null && $role->name === RoleName::ADMIN->value;
    }

    public static function isSystemRole(?Role $role): bool
    {
        return $role !== null && in_array($role->name, self::SYSTEM_ROLES, true);
    }

    /**
     * Pastikan seluruh permission terdaftar dan role dasar mendapat permission bawaannya.
     */
    public static function syncPermissionsAndDefaults(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allNames = self::allPermissionNames();
        $newlyCreated = [];
        foreach ($allNames as $permName) {
            $perm = Permission::findOrCreate($permName, 'web');
            if ($perm->wasRecentlyCreated) {
                $newlyCreated[] = $permName;
            }
        }

        // Bersihkan cache Spatie sesudah memastikan permission baru tercatat di DB agar syncPermissions selalu akurat
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $defaultsByRole = [
            RoleName::ADMIN->value => self::adminPermissionNames(),
            RoleName::KEPALA_DESA->value => self::kadesPermissionNames(),
            RoleName::KETUA_RT->value => self::rtPermissionNames(),
        ];

        foreach ($defaultsByRole as $roleName => $perms) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if (! $role) {
                continue;
            }

            // Admin selalu sinkron semua permission admin.* agar bebas self-lockout.
            // Kades & RT diset bawaan bila belum pernah dikonfigurasi (0 permission),
            // dan otomatis mendapat permission baru yang baru ditambahkan ke katalog.
            if ($roleName === RoleName::ADMIN->value || $role->permissions()->count() === 0) {
                $permModels = Permission::where('guard_name', 'web')
                    ->whereIn('name', $perms)
                    ->get();
                $role->syncPermissions($permModels);
                self::forgetRoleCache($role->id);
            } elseif ($newlyCreated !== []) {
                $newForRole = array_values(array_intersect($perms, $newlyCreated));
                if ($newForRole !== []) {
                    $newPermModels = Permission::where('guard_name', 'web')
                        ->whereIn('name', $newForRole)
                        ->get();
                    $role->givePermissionTo($newPermModels);
                    self::forgetRoleCache($role->id);
                }
            }
        }
    }

    /**
     * Ambil daftar permission milik role dari cache berdurasi 60 menit.
     *
     * @return list<string>
     */
    public static function getRolePermissionsCached(int $roleId): array
    {
        return Cache::remember("role_permissions:{$roleId}", self::CACHE_TTL_SECONDS, static function () use ($roleId): array {
            $role = Role::with('permissions:id,name')->find($roleId);

            return $role ? $role->permissions->pluck('name')->values()->all() : [];
        });
    }

    /**
     * Hapus cache matrix role tertentu sekaligus reset cache Spatie Permission.
     */
    public static function forgetRoleCache(int $roleId): void
    {
        Cache::forget("role_permissions:{$roleId}");
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Cek apakah user memiliki permission menggunakan cache role 60 menit.
     */
    public static function userHasPermission(?User $user, string $permission): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole(RoleName::ADMIN->value) && str_starts_with($permission, 'admin.')) {
            return true;
        }

        try {
            if ($user->hasDirectPermission($permission)) {
                return true;
            }
        } catch (PermissionDoesNotExist) {
            if (! in_array($permission, self::allPermissionNames(), true)) {
                return false;
            }

            self::syncPermissionsAndDefaults();
            $user->unsetRelation('roles')->unsetRelation('permissions');

            if ($user->hasDirectPermission($permission)) {
                return true;
            }
        }

        foreach ($user->roles as $role) {
            if (in_array($permission, self::getRolePermissionsCached($role->id), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function userHasAnyPermission(?User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::userHasPermission($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    public static function formatRoleDisplayName(string $name): string
    {
        return RoleName::tryFrom($name)?->label()
            ?? ucwords(str_replace(['_', '-'], ' ', $name));
    }
}
