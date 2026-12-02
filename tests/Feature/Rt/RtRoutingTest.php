<?php

namespace Tests\Feature\Rt;

use App\Enums\RoleName;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_rt_routes_require_authenticated_ketua_rt_role_and_redirect_on_dashboard(): void
    {
        $this->get(route('rt.dashboard'))->assertRedirect(route('login'));

        foreach ([RoleName::ADMIN, RoleName::KEPALA_DESA, RoleName::MASYARAKAT] as $role) {
            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);
            $this->actingAs($user)->get(route('rt.dashboard'))->assertForbidden();
        }

        $rt1 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $ketuaRt = User::factory()->create(['is_active' => true, 'rt_id' => $rt1->id]);
        $ketuaRt->assignRole(RoleName::KETUA_RT->value);

        $this->actingAs($ketuaRt)->get(route('dashboard'))->assertRedirect(route('rt.dashboard'));
        $this->actingAs($ketuaRt)->get(route('rt.dashboard'))->assertOk();
    }

    public function test_inactive_ketua_rt_receives_forbidden_and_cross_rt_laporan_returns_not_found(): void
    {
        $rt1 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $rt2 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 02', 'kode' => 'RT-02']);

        $inactiveRt = User::factory()->create(['is_active' => false, 'rt_id' => $rt1->id]);
        $inactiveRt->assignRole(RoleName::KETUA_RT->value);

        $this->actingAs($inactiveRt)->get(route('rt.dashboard'))->assertForbidden();

        $ketuaRt1 = User::factory()->create(['is_active' => true, 'rt_id' => $rt1->id]);
        $ketuaRt1->assignRole(RoleName::KETUA_RT->value);

        $wargaRt2 = User::factory()->create(['is_active' => true, 'rt_id' => $rt2->id]);
        $kategori = KategoriLaporan::create(['nama' => 'Infrastruktur', 'slug' => 'infrastruktur', 'aktif' => true]);

        $laporanRt2 = Laporan::create([
            'nomor_laporan' => 'LAP-RT2-001',
            'user_id' => $wargaRt2->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt2->id,
            'judul' => 'Jalan Rusak RT 02',
            'deskripsi' => 'Jalan berlubang di depan pos kamling RT 02.',
            'latitude' => -7.151,
            'longitude' => 110.141,
        ]);

        $this->actingAs($ketuaRt1)->get(route('rt.laporan.show', $laporanRt2))->assertNotFound();
    }
}
