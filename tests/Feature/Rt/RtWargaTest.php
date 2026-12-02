<?php

namespace Tests\Feature\Rt;

use App\Models\MutasiWarga;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RtWargaTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_rt_sees_masked_nik_in_list_and_full_nik_with_activitylog_in_detail(): void
    {
        $wargaRt1 = Warga::where('rt_id', $this->rt1->rt_id)->where('nama_lengkap', 'Slamet Riyadi')->firstOrFail();
        $wargaRt2 = Warga::where('rt_id', '!=', $this->rt1->rt_id)->firstOrFail();

        $this->actingAs($this->rt1)
            ->get(route('rt.warga.index'))
            ->assertOk()
            ->assertSee('Slamet Riyadi')
            ->assertSee($wargaRt1->masked_nik)
            ->assertDontSee($wargaRt1->nik)
            ->assertDontSee($wargaRt2->nama_lengkap);

        $this->actingAs($this->rt1)
            ->get(route('rt.warga.show', $wargaRt1))
            ->assertOk()
            ->assertSee($wargaRt1->nik);

        $this->assertTrue(
            Activity::where('log_name', 'akses_nik')
                ->where('subject_id', $wargaRt1->id)
                ->where('causer_id', $this->rt1->id)
                ->exists()
        );
    }

    public function test_rt_can_record_mutasi_and_is_isolated_from_other_rt_warga(): void
    {
        $wargaRt1 = Warga::where('rt_id', $this->rt1->rt_id)->where('nama_lengkap', 'Agus Salim')->firstOrFail();
        $wargaRt2 = Warga::where('rt_id', '!=', $this->rt1->rt_id)->firstOrFail();

        $this->actingAs($this->rt1)->get(route('rt.warga.show', $wargaRt2))->assertNotFound();
        $this->actingAs($this->rt1)->post(route('rt.warga.mutasi', $wargaRt2), [
            'tipe' => 'wafat',
            'tanggal' => now()->toDateString(),
        ])->assertNotFound();

        $this->actingAs($this->rt1)
            ->post(route('rt.warga.mutasi', $wargaRt1), [
                'tipe' => 'pindah_keluar',
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Pindah domisili kerja ke luar kota.',
            ])
            ->assertRedirect(route('rt.warga.show', $wargaRt1));

        $this->assertDatabaseHas('mutasi_warga', [
            'warga_id' => $wargaRt1->id,
            'tipe' => 'pindah_keluar',
        ]);
        $this->assertSame('pindah', $wargaRt1->fresh()->status_kependudukan);
        $this->assertInstanceOf(MutasiWarga::class, $wargaRt1->mutasi()->first());
        $this->assertTrue(Notifikasi::where('user_id', $this->kades->id)->where('judul', 'Usulan Mutasi Data Warga RT')->exists());
    }

    public function test_rt_warga_search_and_status_filter(): void
    {
        $this->actingAs($this->rt1)
            ->get(route('rt.warga.index', ['q' => 'Slamet', 'status' => 'aktif']))
            ->assertOk()
            ->assertSee('Slamet Riyadi')
            ->assertDontSee('Agus Salim');
    }
}
