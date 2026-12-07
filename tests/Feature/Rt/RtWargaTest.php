<?php

namespace Tests\Feature\Rt;

use App\Models\MutasiWarga;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_rt_cannot_see_nik_in_list_or_detail_and_respects_rt_isolation(): void
    {
        $wargaRt1 = Warga::where('rt_id', $this->rt1->rt_id)->where('nama_lengkap', 'Slamet Riyadi')->firstOrFail();
        $wargaRt2 = Warga::where('rt_id', '!=', $this->rt1->rt_id)->firstOrFail();

        $this->actingAs($this->rt1)
            ->get(route('rt.warga.index'))
            ->assertOk()
            ->assertSee('Slamet Riyadi')
            ->assertDontSee($wargaRt1->masked_nik)
            ->assertDontSee($wargaRt1->nik)
            ->assertDontSee($wargaRt2->nama_lengkap);

        $this->actingAs($this->rt1)
            ->get(route('rt.warga.show', $wargaRt1))
            ->assertOk()
            ->assertSee('Slamet Riyadi')
            ->assertDontSee($wargaRt1->nik)
            ->assertDontSee($wargaRt1->masked_nik);

        $this->assertFalse($this->rt1->can('viewFullNik', $wargaRt1));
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

        $this->actingAs($this->rt1)
            ->get(route('rt.warga.index', ['tab' => 'keluarga']))
            ->assertOk()
            ->assertSee('Data Keluarga (KK)');

        $wargaRt1 = Warga::where('rt_id', $this->rt1->rt_id)->firstOrFail();
        $this->actingAs($this->rt1)
            ->post(route('rt.warga.perubahan', $wargaRt1), [
                'bidang' => 'alamat',
                'nilai_baru' => 'Jl. Mawar Baru No. 99 RT 01',
                'keterangan' => 'Pindah gang masih dalam wilayah RT 01.',
            ])
            ->assertRedirect(route('rt.warga.show', $wargaRt1))
            ->assertSessionHas('success');

        $this->assertTrue(Notifikasi::where('user_id', $this->kades->id)->where('judul', 'Pengajuan Perubahan Data Penduduk RT')->exists());
    }
}
