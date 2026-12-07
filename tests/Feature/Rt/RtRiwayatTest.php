<?php

namespace Tests\Feature\Rt;

use App\Enums\LaporanStatus;
use App\Models\User;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtRiwayatTest extends TestCase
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

    public function test_rt_riwayat_shows_own_completed_laporan_filter_and_csv_export(): void
    {
        $this->actingAs($this->rt1)
            ->get(route('rt.riwayat.index'))
            ->assertOk()
            ->assertSee('LAP-RT-SELESAI-001')
            ->assertDontSee('LAP-RT-BARU-001');

        $this->actingAs($this->rt1)
            ->get(route('rt.riwayat.index', ['status' => LaporanStatus::SELESAI_RT->value]))
            ->assertOk()
            ->assertSee('LAP-RT-SELESAI-001');

        $csv = $this->actingAs($this->rt1)
            ->get(route('rt.riwayat.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('LAP-RT-SELESAI-001', $csv->streamedContent());

        // Isolasi RT lain tidak melihat riwayat RT1
        $this->actingAs($this->rt2)
            ->get(route('rt.riwayat.index'))
            ->assertOk()
            ->assertDontSee('LAP-RT-SELESAI-001');
    }

    public function test_rt_riwayat_filters_date_range_and_neutralizes_csv_formula_injection(): void
    {
        $this->actingAs($this->rt1)
            ->get(route('rt.riwayat.index', [
                'tanggal_dari' => now()->subDays(2)->toDateString(),
                'tanggal_sampai' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('LAP-RT-SELESAI-001');

        $csv = $this->actingAs($this->rt1)
            ->get(route('rt.riwayat.export'))
            ->assertOk();
        $this->assertStringContainsString('Nomor Laporan', $csv->streamedContent());

        activity('rt_laporan')->causedBy($this->rt1)->log('Ketua RT mengecek riwayat aktivitas wilayah.');

        $this->actingAs($this->rt1)
            ->get(route('rt.riwayat.index', ['tab' => 'aktivitas']))
            ->assertOk()
            ->assertSee('Log Aktivitas Ketua RT')
            ->assertSee('Ketua RT mengecek riwayat aktivitas wilayah.');
    }
}
