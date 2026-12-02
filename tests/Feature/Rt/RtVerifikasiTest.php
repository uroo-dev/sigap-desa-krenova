<?php

namespace Tests\Feature\Rt;

use App\Enums\LaporanStatus;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RtVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $rt2;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->rt2 = User::where('email', 'rt2@sigap.test')->firstOrFail();
    }

    public function test_rt_can_verify_baru_laporan_upload_photos_log_activity_and_notify_warga(): void
    {
        $laporan = Laporan::where('nomor_laporan', 'LAP-RT-BARU-001')->firstOrFail();
        Cache::put('rt_sidebar_counts_'.$this->rt1->id, ['laporan' => 99], 60);

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.index'))
            ->assertOk()
            ->assertSee('LAP-RT-BARU-001')
            ->assertDontSee('LAP-RT-BARU-003');

        $foto1 = UploadedFile::fake()->image('cek-lapangan-1.jpg', 800, 600);
        $foto2 = UploadedFile::fake()->image('cek-lapangan-2.png', 800, 600);

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporan), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => 'Sudah dicek di lokasi bersama warga, cukup ditangani gotong royong RT.',
                'foto_verifikasi' => [$foto1, $foto2],
            ])
            ->assertRedirect(route('rt.laporan.show', $laporan));

        $fresh = $laporan->fresh();
        $this->assertSame(LaporanStatus::DIVERIFIKASI_RT, $fresh->status);
        $this->assertSame('mandiri', $fresh->jalur_penanganan);
        $this->assertCount(2, $fresh->foto_verifikasi);
        Storage::disk('public')->assertExists($fresh->foto_verifikasi[0]);

        $this->assertTrue(Activity::where('log_name', 'rt_laporan')->where('subject_id', $laporan->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $laporan->user_id)->where('judul', 'Laporan Anda Telah Diverifikasi RT')->exists());
        $this->assertNull(Cache::get('rt_sidebar_counts_'.$this->rt1->id));
    }

    public function test_rt_can_reject_baru_laporan_and_enforces_status_validation_and_isolation(): void
    {
        $laporanRt1 = Laporan::where('nomor_laporan', 'LAP-RT-BARU-002')->firstOrFail();
        $laporanRt2 = Laporan::where('nomor_laporan', 'LAP-RT-BARU-003')->firstOrFail();

        // Isolasi RT lain: RT1 tidak boleh akses/mutasi laporan RT2 (404)
        $this->actingAs($this->rt1)->get(route('rt.laporan.show', $laporanRt2))->assertNotFound();
        $this->actingAs($this->rt1)->post(route('rt.laporan.verifikasi', $laporanRt2), [
            'jalur_penanganan' => 'mandiri',
            'catatan_rt' => 'Percobaan lintas RT yang wajib ditolak dengan 404.',
            'foto_verifikasi' => [UploadedFile::fake()->image('x.jpg')],
        ])->assertNotFound();

        // Negative validation: foto wajib & catatan min 20 karakter
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporanRt1), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => 'Terlalu singkat',
            ])
            ->assertSessionHasErrors(['catatan_rt', 'foto_verifikasi']);

        // Tolak laporan sah
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.tolak', $laporanRt1), [
                'catatan_rt' => 'Lokasi yang dilaporkan bukan fasilitas umum melainkan lahan pribadi tertutup.',
            ])
            ->assertRedirect(route('rt.laporan.show', $laporanRt1));

        $this->assertSame(LaporanStatus::DITOLAK_RT, $laporanRt1->fresh()->status);

        // Guard status: laporan yang sudah ditolak tidak boleh diverifikasi ulang
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporanRt1), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => 'Mencoba memverifikasi ulang laporan yang sudah berstatus ditolak.',
                'foto_verifikasi' => [UploadedFile::fake()->image('ulang.jpg')],
            ])
            ->assertSessionHas('error');
    }
}
