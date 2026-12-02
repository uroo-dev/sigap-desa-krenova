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

class RtPenangananTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
    }

    public function test_rt_can_update_progress_with_photo_and_mark_mandiri_laporan_selesai(): void
    {
        $laporan = Laporan::where('nomor_laporan', 'LAP-RT-VER-001')->firstOrFail();

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.index', ['tab' => 'dalam_proses']))
            ->assertOk()
            ->assertSee('LAP-RT-VER-001');

        // Step 1: Update progress
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.progress', $laporan), [
                'catatan' => 'Pembersihan sedimentasi parit sepanjang 25 meter bersama 6 warga.',
                'foto' => [UploadedFile::fake()->image('progres-1.jpg', 640, 480)],
            ])
            ->assertRedirect(route('rt.laporan.show', $laporan));

        $fresh = $laporan->fresh('progress');
        $this->assertSame(LaporanStatus::DALAM_PROSES, $fresh->status);
        $this->assertCount(1, $fresh->progress);
        Storage::disk('public')->assertExists($fresh->progress->first()->foto[0]);
        $this->assertTrue(Notifikasi::where('user_id', $laporan->user_id)->where('judul', 'Pembaruan Progres Penanganan RT')->exists());

        // Pastikan tampil di timeline detail
        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Pembersihan sedimentasi parit sepanjang 25 meter');

        // Step 2: Tandai selesai dengan foto sebelum & sesudah
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.selesai', $laporan), [
                'konfirmasi' => '1',
                'foto_sebelum' => UploadedFile::fake()->image('sebelum.jpg', 640, 480),
                'foto_sesudah' => UploadedFile::fake()->image('sesudah.jpg', 640, 480),
                'catatan_penyelesaian' => 'Aliran drainase sudah lancar kembali.',
            ])
            ->assertRedirect(route('rt.laporan.show', $laporan));

        $done = $laporan->fresh();
        $this->assertSame(LaporanStatus::SELESAI_RT, $done->status);
        Storage::disk('public')->assertExists($done->foto_sebelum);
        Storage::disk('public')->assertExists($done->foto_sesudah);
        $this->assertTrue(Notifikasi::where('user_id', $laporan->user_id)->where('judul', 'Penanganan RT Selesai')->exists());
    }

    public function test_penanganan_rejects_cross_rt_access_and_missing_completion_requirements(): void
    {
        $laporanRt2 = Laporan::where('nomor_laporan', 'LAP-RT-VER-002')->firstOrFail();
        $laporanRt1 = Laporan::where('nomor_laporan', 'LAP-RT-VER-001')->firstOrFail();

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.progress', $laporanRt2), ['catatan' => 'Catatan lintas wilayah RT 02.'])
            ->assertNotFound();

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.selesai', $laporanRt1), [
                'catatan_penyelesaian' => 'Tanpa konfirmasi & foto',
            ])
            ->assertSessionHasErrors(['konfirmasi', 'foto_sebelum', 'foto_sesudah']);
    }
}
