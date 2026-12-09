<?php

namespace Tests\Feature\Rt;

use App\Enums\CatatanVerifikasiRt;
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

        // Negative validation: foto wajib; catatan verifikasi boleh kosong atau pendek tanpa batas min 20
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporanRt1), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => '',
            ])
            ->assertSessionHasErrors(['foto_verifikasi'])
            ->assertSessionDoesntHaveErrors(['catatan_rt']);

        // Tolak laporan sah tanpa catatan (kosong diperbolehkan) & pastikan enum preset tersedia di UI
        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $laporanRt1))
            ->assertOk()
            ->assertSee('Template Catatan Cepat (Enum)')
            ->assertSee(CatatanVerifikasiRt::SESUAI_LAPANGAN->value)
            ->assertDontSee('(min. 20 karakter)');

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.tolak', $laporanRt1), [
                'catatan_rt' => '',
            ])
            ->assertRedirect(route('rt.laporan.show', $laporanRt1));

        $this->assertSame(LaporanStatus::DITOLAK_RT, $laporanRt1->fresh()->status);
        $this->assertNull($laporanRt1->fresh()->catatan_rt);

        // Setujui laporan sah milik RT1 dengan nilai Enum & tanpa batasan karakter
        $laporanRt1Baru = Laporan::query()
            ->where('rt_id', $this->rt1->rt_id)
            ->where('status', LaporanStatus::BARU->value)
            ->whereKeyNot($laporanRt1->id)
            ->firstOrFail();

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporanRt1Baru), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => CatatanVerifikasiRt::SESUAI_LAPANGAN->value,
                'foto_verifikasi' => [UploadedFile::fake()->image('enum-ok.jpg')],
            ])
            ->assertRedirect(route('rt.laporan.show', $laporanRt1Baru));

        $this->assertSame(CatatanVerifikasiRt::SESUAI_LAPANGAN->value, $laporanRt1Baru->fresh()->catatan_rt);

        // Guard status: laporan yang sudah ditolak tidak boleh diverifikasi ulang
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporanRt1), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => 'Mencoba memverifikasi ulang laporan yang sudah berstatus ditolak.',
                'foto_verifikasi' => [UploadedFile::fake()->image('ulang.jpg')],
            ])
            ->assertSessionHas('error');
    }

    public function test_rt_verification_auto_fills_foto_cek_lapangan_from_laporan_photos(): void
    {
        $fotoUtama = UploadedFile::fake()->image('aduan-1.jpg', 800, 600)->store('laporan', 'public');
        $fotoKedua = UploadedFile::fake()->image('aduan-2.jpg', 800, 600)->store('laporan', 'public');

        $laporan = Laporan::where('nomor_laporan', 'LAP-RT-BARU-001')->firstOrFail();
        $laporan->update(['foto' => $fotoUtama]);

        activity('laporan_lampiran')
            ->performedOn($laporan)
            ->causedBy($this->rt1)
            ->withProperties(['foto_paths' => [$fotoUtama, $fotoKedua]])
            ->log('Lampiran foto laporan warga');

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Otomatis dari Foto Laporan')
            ->assertSee('Gunakan foto dari laporan warga (2 foto)');

        // Jika eksplisit menolak pakai foto laporan (0) tanpa unggah baru -> wajib gagal validasi
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporan), [
                'jalur_penanganan' => 'mandiri',
                'gunakan_foto_laporan' => '0',
                'catatan_rt' => '',
            ])
            ->assertSessionHasErrors(['foto_verifikasi']);

        // Kirim verifikasi tanpa unggah file baru -> foto cek lapangan otomatis terisi sama dengan foto laporan
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporan), [
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => '',
            ])
            ->assertRedirect(route('rt.laporan.show', $laporan))
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame(LaporanStatus::DIVERIFIKASI_RT, $fresh->status);
        $this->assertSame([$fotoUtama, $fotoKedua], $fresh->foto_verifikasi);

        // Jika RT tetap mengunggah foto baru meski laporan punya foto -> pakai foto baru hasil cek lapangan
        $laporanBaru2 = Laporan::where('nomor_laporan', 'LAP-RT-BARU-002')->firstOrFail();
        $laporanBaru2->update(['foto' => $fotoUtama]);

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $laporanBaru2), [
                'jalur_penanganan' => 'kades',
                'gunakan_foto_laporan' => '0',
                'foto_verifikasi' => [UploadedFile::fake()->image('cek-lapangan-baru.jpg', 800, 600)],
            ])
            ->assertRedirect(route('rt.laporan.show', $laporanBaru2));

        $fresh2 = $laporanBaru2->fresh();
        $this->assertCount(1, $fresh2->foto_verifikasi);
        $this->assertStringStartsWith('verifikasi/', $fresh2->foto_verifikasi[0]);
    }
}
