<?php

namespace Tests\Feature\Rt;

use App\Enums\LaporanStatus;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RtPengajuanTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_rt_can_forward_verified_kades_route_laporan_and_notify_kades(): void
    {
        $laporan = Laporan::where('nomor_laporan', 'LAP-RT-BARU-001')->firstOrFail();

        // Verifikasi dengan jalur 'kades'
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporan), [
                'jalur_penanganan' => 'kades',
                'catatan_rt' => 'Kerusakan memerlukan pengadaan material desa dan teknisi kelistrikan.',
                'foto_verifikasi' => [UploadedFile::fake()->image('cek-kades.jpg', 800, 600)],
            ])
            ->assertRedirect(route('rt.laporan.show', $laporan));

        // Tampil di tab ajukan
        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.index', ['tab' => 'ajukan']))
            ->assertOk()
            ->assertSee('LAP-RT-BARU-001');

        // Kirim pengajuan ke Kades
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.ajukan-kades', $laporan), [
                'urgensi' => 'tinggi',
                'rekomendasi_kades' => 'Mohon disposisi tim teknisi desa untuk perbaikan tiang PJU utama.',
                'catatan_tambahan' => 'Gelap total saat malam hari di akses utama warga.',
            ])
            ->assertRedirect(route('rt.laporan.show', $laporan));

        $fresh = $laporan->fresh();
        $this->assertSame(LaporanStatus::DIAJUKAN_KE_KADES, $fresh->status);
        $this->assertSame('tinggi', $fresh->urgensi);
        $this->assertStringContainsString('tim teknisi desa', (string) $fresh->rekomendasi_kades);

        $this->assertTrue(Notifikasi::where('user_id', $this->kades->id)->where('judul', 'Pengajuan Laporan Baru dari RT')->exists());
        $this->assertTrue(Notifikasi::where('user_id', $laporan->user_id)->where('judul', 'Laporan Diteruskan ke Kepala Desa')->exists());
    }

    public function test_cannot_forward_mandiri_laporan_or_cross_rt_laporan_to_kades(): void
    {
        $mandiri = Laporan::where('nomor_laporan', 'LAP-RT-VER-001')->firstOrFail();
        $laporanRt2 = Laporan::where('nomor_laporan', 'LAP-RT-BARU-003')->firstOrFail();

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.ajukan-kades', $mandiri), [
                'urgensi' => 'sedang',
                'rekomendasi_kades' => 'Mencoba meneruskan laporan jalur mandiri secara langsung.',
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.ajukan-kades', $laporanRt2), [
                'urgensi' => 'tinggi',
                'rekomendasi_kades' => 'Percobaan lintas wilayah RT 02 harus 404.',
            ])
            ->assertNotFound();
    }
}
