<?php

namespace Tests\Feature\Rt;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RtDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $rt2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->rt2 = User::where('email', 'rt2@sigap.test')->firstOrFail();
    }

    public function test_rt_dashboard_shows_only_own_rt_stats_charts_map_and_responsive_classes(): void
    {
        $response = $this->actingAs($this->rt1)->get(route('rt.dashboard'));

        $response->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['laporan_baru'] === 2
                    && $stats['laporan_diverifikasi'] === 1
                    && $stats['laporan_dalam_proses'] === 1
                    && $stats['laporan_selesai'] === 1
                    && $stats['surat_menunggu'] === 2;
            })
            ->assertSee('LAP-RT-BARU-001')
            ->assertSee('LAP-RT-BARU-002')
            ->assertDontSee('LAP-RT-BARU-003')
            ->assertDontSee('LAP-RT-BARU-005')
            ->assertSee('rt-dashboard-chart')
            ->assertSee('rt-dashboard-map')
            ->assertSee('md:hidden')
            ->assertSee('hidden md:block');
    }

    public function test_rt2_sees_isolated_rt2_data_and_non_rt_is_forbidden(): void
    {
        $this->actingAs($this->rt2)
            ->get(route('rt.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['laporan_baru'] === 2 && $stats['surat_menunggu'] === 1)
            ->assertSee('LAP-RT-BARU-003')
            ->assertDontSee('LAP-RT-BARU-001');

        $kades = User::factory()->create(['is_active' => true]);
        $kades->assignRole(RoleName::KEPALA_DESA->value);
        $this->actingAs($kades)->get(route('rt.dashboard'))->assertForbidden();

        $rtNoWilayah = User::factory()->create(['is_active' => true, 'rt_id' => null]);
        $rtNoWilayah->assignRole(RoleName::KETUA_RT->value);
        $this->actingAs($rtNoWilayah)->get(route('rt.dashboard'))->assertForbidden();
    }

    public function test_rt_sidebar_renders_menu_badges_and_caches_per_user_id(): void
    {
        Cache::forget('rt_sidebar_counts_'.$this->rt1->id);

        $this->actingAs($this->rt1)
            ->get(route('rt.dashboard'))
            ->assertOk()
            ->assertSee('Laporan Masuk')
            ->assertSee('Pengajuan ke Kades')
            ->assertSee('Pengantar Surat')
            ->assertSee('Data Warga RT')
            ->assertSee('Peninjauan Ulang')
            ->assertSee('Riwayat Penanganan');

        $cached = Cache::get('rt_sidebar_counts_'.$this->rt1->id);
        $this->assertIsArray($cached);
        $this->assertSame(2, $cached['laporan']);
        $this->assertSame(2, $cached['surat']);
        $this->assertSame(1, $cached['peninjauan']);
        $this->assertSame(2, $cached['notifikasi']);
    }
}
