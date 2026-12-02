<?php

namespace Tests\Feature\Rt;

use App\Enums\LaporanStatus;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtPeninjauanTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $rt2;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->rt2 = User::where('email', 'rt2@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_rt_can_accept_or_forward_peninjauan_ulang(): void
    {
        $tinjau = Laporan::where('nomor_laporan', 'LAP-RT-TINJAU-001')->firstOrFail();

        $this->actingAs($this->rt1)
            ->get(route('rt.peninjauan.index'))
            ->assertOk()
            ->assertSee('LAP-RT-TINJAU-001');

        // Terima -> kembali ke BARU untuk verifikasi ulang RT
        $this->actingAs($this->rt1)
            ->post(route('rt.peninjauan.proses', $tinjau), [
                'keputusan' => 'terima',
                'catatan' => 'Foto baru diterima, dijadwalkan survei lapangan ulang besok pagi.',
            ])
            ->assertRedirect(route('rt.laporan.show', $tinjau));

        $this->assertSame(LaporanStatus::BARU, $tinjau->fresh()->status);

        // Kembalikan ke DITINJAU_ULANG untuk uji opsi teruskan ke Kades
        $tinjau->refresh();
        $tinjau->update(['status' => LaporanStatus::DITINJAU_ULANG]);

        $this->actingAs($this->rt1)
            ->post(route('rt.peninjauan.proses', $tinjau), [
                'keputusan' => 'teruskan',
                'catatan' => 'Permasalahan drainase lintas RT sehingga diteruskan ke Kepala Desa.',
            ])
            ->assertRedirect(route('rt.peninjauan.index'));

        $this->assertSame(LaporanStatus::DIAJUKAN_KE_KADES, $tinjau->fresh()->status);
        $this->assertTrue(Notifikasi::where('user_id', $this->kades->id)->where('judul', 'Peninjauan Ulang Diteruskan RT')->exists());
    }

    public function test_peninjauan_rejects_other_rt_invalid_status_and_short_note(): void
    {
        $tinjauRt1 = Laporan::where('nomor_laporan', 'LAP-RT-TINJAU-001')->firstOrFail();
        $nonTinjauRt1 = Laporan::where('nomor_laporan', 'LAP-RT-BARU-001')->firstOrFail();

        $this->actingAs($this->rt2)
            ->post(route('rt.peninjauan.proses', $tinjauRt1), [
                'keputusan' => 'terima',
                'catatan' => 'Percobaan RT lain wajib ditolak 404.',
            ])
            ->assertNotFound();

        $this->actingAs($this->rt1)
            ->post(route('rt.peninjauan.proses', $nonTinjauRt1), [
                'keputusan' => 'terima',
                'catatan' => 'Laporan bukan ditinjau ulang.',
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->rt1)
            ->post(route('rt.peninjauan.proses', $tinjauRt1), [
                'keputusan' => 'terima',
                'catatan' => 'Singkat',
            ])
            ->assertSessionHasErrors('catatan');
    }
}
