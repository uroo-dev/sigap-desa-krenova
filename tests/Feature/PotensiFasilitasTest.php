<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Livewire\Admin\FasilitasTable;
use App\Models\FasilitasDesa;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PotensiFasilitasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, FasilitasSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_fasilitas_crud_and_public_map_display_real_data_while_potensi_is_removed(): void
    {
        $this->assertSame(5, FasilitasDesa::count());

        Livewire::actingAs($this->admin)
            ->test(FasilitasTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Perpustakaan Desa')
            ->set('kategori', 'pendidikan')
            ->set('latitude', '-7.1501')
            ->set('longitude', '110.1401')
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->get(route('publik.peta'))
            ->assertOk()
            ->assertSee('Perpustakaan Desa')
            ->assertDontSee('layer-toggle-potensi');

        $this->get('/potensi-desa')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/potensi')->assertNotFound();
    }

    public function test_non_admin_cannot_access_fasilitas_admin_page(): void
    {
        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)->get(route('admin.fasilitas.index'))->assertForbidden();
    }
}
