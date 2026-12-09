<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\PrioritasLaporan;
use App\Enums\RoleName;
use App\Livewire\Admin\KategoriLaporanTable;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class LaporanPrioritasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kades;

    private User $rt1;

    private User $warga;

    private Wilayah $rt01;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([KadesTestSeeder::class, RtTestSeeder::class]);

        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->rt01 = Wilayah::where('kode', 'RT-01')->firstOrFail();

        $this->warga = User::factory()->create([
            'name' => 'Warga Prioritas Uji',
            'rt_id' => $this->rt01->id,
            'is_active' => true,
        ]);
        $this->warga->assignRole(RoleName::MASYARAKAT->value);
    }

    public function test_admin_can_configure_category_default_priority_and_submissions_inherit_it(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.kategori-laporan.store'), [
                'nama' => 'Tanggul Kritis',
                'ikon' => 'waves',
                'prioritas_bawaan' => PrioritasLaporan::TINGGI->value,
                'deskripsi' => 'Kategori keadaan darurat tanggul desa.',
            ])
            ->assertRedirect(route('admin.kategori-laporan.index'));

        $katTinggi = KategoriLaporan::where('nama', 'Tanggul Kritis')->firstOrFail();
        $this->assertSame(PrioritasLaporan::TINGGI, $katTinggi->prioritasBawaan());

        Livewire::actingAs($this->admin)
            ->test(KategoriLaporanTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Kebersihan Taman')
            ->set('prioritas_bawaan', PrioritasLaporan::RENDAH->value)
            ->call('save')
            ->assertHasNoErrors();

        $katRendah = KategoriLaporan::where('nama', 'Kebersihan Taman')->firstOrFail();
        $this->assertSame(PrioritasLaporan::RENDAH, $katRendah->prioritasBawaan());

        // Warga kirim laporan pada kategori prioritas TINGGI
        $this->actingAs($this->warga)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Tanggul Sungai Retak',
                'deskripsi' => 'Debit air tinggi berpotensi meluap.',
                'kategori_id' => $katTinggi->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.1520,
                'longitude' => 110.1420,
                'foto' => [UploadedFile::fake()->image('tanggul.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        $laporanTinggi = Laporan::where('judul', 'Tanggul Sungai Retak')->firstOrFail();
        $this->assertSame(PrioritasLaporan::TINGGI->value, $laporanTinggi->prioritas);
        $this->assertNull($laporanTinggi->peringkat_prioritas);

        // Warga kirim laporan pada kategori prioritas RENDAH
        $this->actingAs($this->warga)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Rumput Taman Tinggi',
                'deskripsi' => 'Perlu pemangkasan berkala.',
                'kategori_id' => $katRendah->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.1530,
                'longitude' => 110.1430,
                'foto' => [UploadedFile::fake()->image('taman.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        $laporanRendah = Laporan::where('judul', 'Rumput Taman Tinggi')->firstOrFail();
        $this->assertSame(PrioritasLaporan::RENDAH->value, $laporanRendah->prioritas);
    }

    public function test_rt_can_rank_rt_handled_laporan_and_cannot_rank_forwarded_or_other_rt_laporan(): void
    {
        $baruRt = Laporan::where('nomor_laporan', 'LAP-RT-BARU-001')->firstOrFail();
        $mandiriRt = Laporan::where('nomor_laporan', 'LAP-RT-VER-001')->firstOrFail();
        $rt2Laporan = Laporan::where('nomor_laporan', 'LAP-RT-BARU-003')->firstOrFail();
        $kadesLaporan = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $mandiriRt))
            ->assertOk()
            ->assertSee('Peringkat Prioritas Ketua RT');

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.prioritas', $mandiriRt), [
                'prioritas' => PrioritasLaporan::TINGGI->value,
                'peringkat_prioritas' => 1,
            ])
            ->assertRedirect(route('rt.laporan.show', $mandiriRt))
            ->assertSessionHas('success');

        $mandiriFresh = $mandiriRt->fresh();
        $this->assertSame(PrioritasLaporan::TINGGI->value, $mandiriFresh->prioritas);
        $this->assertSame(1, $mandiriFresh->peringkat_prioritas);
        $this->assertTrue(Activity::where('log_name', 'rt_laporan')->where('subject_id', $mandiriRt->id)->exists());

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.index', ['tab' => 'dalam_proses']))
            ->assertOk()
            ->assertSee('Peringkat #1');

        // RT juga dapat langsung memberi peringkat pada laporan Baru Masuk
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.prioritas', $baruRt), [
                'prioritas' => PrioritasLaporan::SEDANG->value,
                'peringkat_prioritas' => 2,
            ])
            ->assertRedirect(route('rt.laporan.show', $baruRt));
        $this->assertSame(2, $baruRt->fresh()->peringkat_prioritas);

        // Laporan yang sudah diteruskan ke Kades (bahkan di RT yang sama) tidak dapat diubah peringkatnya oleh RT
        $kadesLaporan->update(['rt_id' => $this->rt01->id]);
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.prioritas', $kadesLaporan), [
                'prioritas' => PrioritasLaporan::RENDAH->value,
                'peringkat_prioritas' => 5,
            ])
            ->assertSessionHas('error');

        // Isolasi lintas RT -> 404
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.prioritas', $rt2Laporan), [
                'prioritas' => PrioritasLaporan::TINGGI->value,
            ])
            ->assertNotFound();
    }

    public function test_kades_can_rank_forwarded_laporan_and_cannot_rank_unforwarded_rt_laporan(): void
    {
        $forwarded = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();
        $rtOnly = Laporan::where('nomor_laporan', 'LAP-RT-BARU-001')->firstOrFail();

        $this->assertSame(LaporanStatus::DIAJUKAN_KE_KADES, $forwarded->status);

        $this->actingAs($this->kades)
            ->get(route('kades.laporan.show', $forwarded))
            ->assertOk()
            ->assertSee('Peringkat Prioritas Kepala Desa');

        $this->actingAs($this->kades)
            ->post(route('kades.laporan.prioritas', $forwarded), [
                'prioritas' => PrioritasLaporan::TINGGI->value,
                'peringkat_prioritas' => 1,
            ])
            ->assertRedirect(route('kades.laporan.show', $forwarded))
            ->assertSessionHas('success');

        $fresh = $forwarded->fresh();
        $this->assertSame(PrioritasLaporan::TINGGI->value, $fresh->prioritas);
        $this->assertSame(1, $fresh->peringkat_prioritas);
        $this->assertTrue(Activity::where('log_name', 'kades_laporan')->where('subject_id', $forwarded->id)->exists());

        $this->actingAs($this->kades)
            ->get(route('kades.laporan.index', ['tab' => 'menunggu']))
            ->assertOk()
            ->assertSee('Peringkat #1');

        // Laporan yang masih di tangan RT tidak boleh diberi peringkat Kades
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.prioritas', $rtOnly), [
                'prioritas' => PrioritasLaporan::TINGGI->value,
                'peringkat_prioritas' => 1,
            ])
            ->assertSessionHas('error');
    }
}
