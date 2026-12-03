<?php

namespace Tests\Feature\Rbac;

use App\Enums\RoleName;
use App\Livewire\Admin\RolePermissionMatrix;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\PermissionCatalog;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_admin_role_is_locked_against_edit_and_deletion(): void
    {
        $adminRole = Role::where('name', RoleName::ADMIN->value)->firstOrFail();
        $initialCount = $adminRole->permissions()->count();
        $this->assertGreaterThan(10, $initialCount);

        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('selectRole', $adminRole->id)
            ->assertSee('Role Admin Sistem Terkunci Permanen')
            ->call('togglePermission', 'admin.users.view')
            ->call('savePermissions')
            ->assertDispatched('sigap-toast', type: 'error')
            ->call('deleteCustomRole')
            ->assertDispatched('sigap-toast', type: 'error');

        $this->assertSame($initialCount, $adminRole->fresh()->permissions()->count());
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
    }

    public function test_system_roles_cannot_be_deleted_while_custom_roles_follow_user_assignment_guard(): void
    {
        foreach (PermissionCatalog::SYSTEM_ROLES as $sysRoleName) {
            $sysRole = Role::where('name', $sysRoleName)->firstOrFail();
            Livewire::actingAs($this->admin)
                ->test(RolePermissionMatrix::class)
                ->call('selectRole', $sysRole->id)
                ->call('confirmDeleteRole')
                ->assertDispatched('sigap-toast', type: 'error');

            $this->assertDatabaseHas('roles', ['id' => $sysRole->id]);
        }

        // Buat custom role baru
        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('openCreateRoleModal')
            ->set('newRoleName', 'operator_kependudukan')
            ->call('createCustomRole')
            ->assertDispatched('sigap-toast', type: 'success');

        $customRole = Role::where('name', 'operator_kependudukan')->firstOrFail();
        $operator = User::factory()->create(['is_active' => true]);
        $operator->assignRole($customRole->name);

        // Tidak boleh hapus selama masih ada user yang memakai role tersebut
        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('selectRole', $customRole->id)
            ->call('deleteCustomRole')
            ->assertDispatched('sigap-toast', type: 'error');

        $this->assertDatabaseHas('roles', ['id' => $customRole->id]);

        // Lepaskan user lalu hapus role -> sukses
        $operator->syncRoles([RoleName::MASYARAKAT->value]);
        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('selectRole', $customRole->id)
            ->call('deleteCustomRole')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_granular_matrix_saves_activitylog_diff_invalidates_cache_hides_sidebar_and_protects_routes(): void
    {
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $warga = Warga::create([
            'rt_id' => $rt->id,
            'nik' => '3301010101890001',
            'nama_lengkap' => 'Warga Matrix Test',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1989-01-01',
        ]);

        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('openCreateRoleModal')
            ->set('newRoleName', 'operator_warga')
            ->call('createCustomRole');

        $customRole = Role::where('name', 'operator_warga')->firstOrFail();

        // Prime cache terlebih dahulu lalu simpan permission baru
        PermissionCatalog::getRolePermissionsCached($customRole->id);
        $this->assertTrue(Cache::has("role_permissions:{$customRole->id}"));

        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('selectRole', $customRole->id)
            ->call('togglePermission', 'admin.dashboard.view')
            ->call('togglePermission', 'admin.warga.view')
            ->call('togglePermission', 'admin.warga.create')
            ->call('savePermissions')
            ->assertDispatched('sigap-toast', type: 'success');

        $cachedAfterSave = Cache::get("role_permissions:{$customRole->id}");
        $this->assertIsArray($cachedAfterSave);
        $this->assertContains('admin.warga.view', $cachedAfterSave);
        $this->assertNotContains('admin.backup.manage', $cachedAfterSave);

        // ActivityLog mencatat diff before/after/added/removed
        $log = Activity::where('log_name', 'rbac')
            ->where('subject_id', $customRole->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame([], $log->properties['before']);
        $this->assertContains('admin.warga.view', $log->properties['added']);

        $operator = User::factory()->create(['is_active' => true]);
        $operator->assignRole($customRole->name);

        // Operator diarahkan ke /admin & sidebar hanya tampilkan menu berizin
        $this->actingAs($operator)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));

        $this->actingAs($operator)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Data Masyarakat')
            ->assertDontSee('Backup Data')
            ->assertDontSee('Role &amp; Permission', false);

        // Route yang diizinkan vs route yang diblokir secara granular
        $this->actingAs($operator)->get(route('admin.masyarakat.index'))->assertOk();
        $this->actingAs($operator)->get(route('admin.masyarakat.warga.create'))->assertOk();
        $this->actingAs($operator)->delete(route('admin.masyarakat.warga.destroy', $warga))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.backup.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.roles.index'))->assertForbidden();

        // Cabut admin.warga.view -> cache langsung ter-update, akses langsung 403 & menu hilang
        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('selectRole', $customRole->id)
            ->call('togglePermission', 'admin.warga.view')
            ->call('savePermissions')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->assertNotContains('admin.warga.view', Cache::get("role_permissions:{$customRole->id}"));
        $this->actingAs($operator)->get(route('admin.masyarakat.index'))->assertForbidden();
        $this->actingAs($operator)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Data Masyarakat');
    }

    public function test_kades_sidebar_and_route_respect_revoked_permission_from_matrix(): void
    {
        $kadesRole = Role::where('name', RoleName::KEPALA_DESA->value)->firstOrFail();
        $kades = User::factory()->create(['is_active' => true]);
        $kades->assignRole($kadesRole->name);

        $this->actingAs($kades)->get(route('kades.surat.index'))->assertOk();

        // Cabut izin kades.surat.view dari Kepala Desa melalui Matrix
        Livewire::actingAs($this->admin)
            ->test(RolePermissionMatrix::class)
            ->call('selectRole', $kadesRole->id)
            ->call('togglePermission', 'kades.surat.view')
            ->call('savePermissions')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->actingAs($kades)->get(route('kades.surat.index'))->assertForbidden();
        $dashRes = $this->actingAs($kades)->get(route('kades.dashboard'))->assertOk();
        $html = $dashRes->getContent();
        preg_match('/<aside\b.*?<\/aside>/s', (string) $html, $asideMatches);
        $this->assertNotEmpty($asideMatches);
        $this->assertStringNotContainsString('Persetujuan Surat', $asideMatches[0]);
    }

    public function test_role_matrix_page_renders_for_admin_and_forbidden_for_masyarakat(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Role &amp; Permission Matrix', false)
            ->assertSee('Buat Role Baru');

        $warga = User::factory()->create(['is_active' => true]);
        $warga->assignRole(RoleName::MASYARAKAT->value);
        $this->actingAs($warga)->get(route('admin.roles.index'))->assertForbidden();
    }
}
