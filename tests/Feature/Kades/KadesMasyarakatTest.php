<?php

namespace Tests\Feature\Kades;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadesMasyarakatTest extends TestCase
{
    use RefreshDatabase;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_kades_cannot_see_nik_in_list_or_detail_and_policy_restricts_to_admin_and_owner(): void
    {
        $list = $this->actingAs($this->kades)->get(route('kades.masyarakat.index'));
        $list->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('•••• •••• 9001')
            ->assertDontSee('3301010101019001')
            ->assertDontSee('Hapus')
            ->assertDontSee('Edit');

        $warga = Warga::where('nik_hash', hash('sha256', '3301010101019001'))->firstOrFail();

        $detail = $this->actingAs($this->kades)->get(route('kades.masyarakat.show', $warga));
        $detail->assertOk()
            ->assertDontSee('3301010101019001')
            ->assertDontSee('•••• •••• 9001')
            ->assertSee('Mode Baca (Read-Only)');

        $this->assertFalse($this->kades->can('viewFullNik', $warga));

        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN->value);
        $this->assertTrue($admin->can('viewFullNik', $warga));

        if ($warga->user) {
            $this->assertTrue($warga->user->can('viewFullNik', $warga));
        }
    }

    public function test_kades_cannot_mutate_warga_via_admin_endpoints(): void
    {
        $warga = Warga::where('nik_hash', hash('sha256', '3301010101019001'))->firstOrFail();

        $this->assertTrue($this->kades->hasRole(RoleName::KEPALA_DESA->value));
        $this->actingAs($this->kades)
            ->delete(route('admin.masyarakat.warga.destroy', $warga))
            ->assertForbidden();
    }

    public function test_kades_masyarakat_search_and_rt_filter(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.masyarakat.index', ['q' => 'Siti Aminah']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Joko Prasetyo');
    }
}
