<?php

namespace Tests\Feature;

use App\Livewire\Admin\KeluargaTable;
use App\Livewire\Admin\WargaTable;
use App\Models\AparaturDesa;
use App\Models\Berita;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\Pengaturan;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\AparaturDesaSeeder;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminUpgradeFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $rt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PengaturanSeeder::class, WilayahSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->rt = Wilayah::where('tipe', 'rt')->firstOrFail();
    }

    public function test_admin_dashboard_and_all_20_modules_render_cleanly_without_potensi(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Administrasi Desa')
            ->assertSee('Pusat Akses Modul Administrasi Desa')
            ->assertSee('Data Kelahiran')
            ->assertSee('Data Kematian')
            ->assertSee('Data Mutasi Penduduk')
            ->assertSee('Statistik Administrasi')
            ->assertDontSee('Potensi Desa');

        $adminRoutes = [
            route('admin.users.index'),
            route('admin.roles.index'),
            route('admin.masyarakat.index'),
            route('admin.masyarakat.index', ['tab' => 'keluarga']),
            route('admin.masyarakat.index', ['tab' => 'kelahiran']),
            route('admin.masyarakat.index', ['tab' => 'kematian']),
            route('admin.masyarakat.index', ['tab' => 'mutasi']),
            route('admin.masyarakat.index', ['tab' => 'statistik']),
            route('admin.wilayah.index'),
            route('admin.wilayah.index', ['tipe' => 'dusun']),
            route('admin.wilayah.index', ['tipe' => 'rw']),
            route('admin.wilayah.index', ['tipe' => 'rt']),
            route('admin.aparatur.index'),
            route('admin.fasilitas.index'),
            route('admin.kategori-laporan.index'),
            route('admin.jenis-surat.index'),
            route('admin.surat.index'),
            route('admin.laporan.index'),
            route('admin.berita.index'),
            route('admin.log.index'),
            route('admin.pengaturan.edit'),
        ];

        foreach ($adminRoutes as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_warga_nik_eye_toggle_reveals_nik_and_logs_access(): void
    {
        $warga = Warga::create([
            'nik' => '3301011205920004',
            'nama_lengkap' => 'Rudi Hartono',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1992-05-12',
            'rt_id' => $this->rt->id,
        ]);

        Livewire::actingAs($this->admin)
            ->test(WargaTable::class)
            ->assertSee('•••• •••• 0004')
            ->assertDontSee('3301011205920004')
            ->call('toggleNikVisibility', $warga->id)
            ->assertSee('3301011205920004')
            ->call('toggleNikVisibility', $warga->id)
            ->assertDontSee('3301011205920004');

        $this->assertTrue(
            Activity::where('log_name', 'akses_nik')->where('subject_id', $warga->id)->exists()
        );
    }

    public function test_frictionless_kk_search_and_inline_member_addition_plus_kk_and_ktp_previews(): void
    {
        $kk = Keluarga::create([
            'no_kk' => '3301010101018888',
            'rt_id' => $this->rt->id,
            'alamat' => 'Jl. Anggrek No. 88',
        ]);

        Livewire::actingAs($this->admin)
            ->test(KeluargaTable::class)
            ->set('quickKkSearch', '3301010101018888')
            ->call('searchQuickKk')
            ->assertSet('selectedQuickKkId', $kk->id)
            ->set('memberMode', 'baru')
            ->set('memberNik', '3301010203880005')
            ->set('memberNama', 'Dewi Sartika')
            ->set('memberJk', 'P')
            ->set('memberTglLahir', '1988-03-02')
            ->set('memberStatusKeluarga', 'kepala_keluarga')
            ->call('saveQuickMember')
            ->assertDispatched('sigap-toast', type: 'success')
            ->assertSee('Dewi Sartika');

        $warga = Warga::where('nik_hash', hash('sha256', '3301010203880005'))->firstOrFail();
        $this->assertSame($kk->id, $warga->keluarga_id);
        $this->assertSame($warga->id, $kk->fresh()->kepala_warga_id);

        // Lookup HTTP redirect langsung ke halaman KK
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.keluarga.lookup', ['q' => '3301010101018888']))
            ->assertRedirect(route('admin.masyarakat.keluarga.show', $kk));

        // Cetak & Preview KK RI + PDF
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.keluarga.preview', $kk))
            ->assertOk()
            ->assertSee('KARTU KELUARGA')
            ->assertSee('3301010101018888')
            ->assertSee('DEWI SARTIKA');

        $pdfKk = $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.keluarga.preview', ['keluarga' => $kk, 'format' => 'pdf']))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfKk->headers->get('content-type'));

        // Cetak & Preview KTP-el & F-1.01 Biodata + PDF
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.warga.preview', $warga))
            ->assertOk()
            ->assertSee('BIODATA PENDUDUK WNI (F-1.01)')
            ->assertSee('3301010203880005')
            ->assertSee('DEWI SARTIKA');

        $pdfKtp = $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.warga.preview', ['warga' => $warga, 'format' => 'pdf']))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfKtp->headers->get('content-type'));
    }

    public function test_kelahiran_and_kematian_direct_recording_work(): void
    {
        $kk = Keluarga::create([
            'no_kk' => '3301010101017777',
            'rt_id' => $this->rt->id,
            'alamat' => 'Dusun Krajan',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.masyarakat.mutasi.store'), [
                'mode' => 'kelahiran_baru',
                'nik' => '3301010101250001',
                'nama_lengkap' => 'Bayi Harapan',
                'jenis_kelamin' => 'L',
                'tanggal' => '2025-01-01',
                'tempat_lahir' => 'Semarang',
                'keluarga_id' => $kk->id,
            ])
            ->assertRedirect(route('admin.masyarakat.index', ['tab' => 'kelahiran']));

        $bayi = Warga::where('nik_hash', hash('sha256', '3301010101250001'))->firstOrFail();
        $this->assertTrue(MutasiWarga::where('warga_id', $bayi->id)->where('tipe', 'lahir')->exists());

        $this->actingAs($this->admin)
            ->post(route('admin.masyarakat.mutasi.store'), [
                'mode' => 'existing',
                'warga_id' => $bayi->id,
                'tipe' => 'wafat',
                'tanggal' => '2026-01-05',
                'keterangan' => 'Meninggal dunia',
            ])
            ->assertRedirect(route('admin.masyarakat.index', ['tab' => 'kematian']));

        $this->assertSame('wafat', $bayi->fresh()->status_kependudukan);
    }

    public function test_wysiwyg_kop_surat_berita_blog_and_aparatur_seeder_branches(): void
    {
        // WYSIWYG Kop Surat tersanitasi & pengaturan basemap tanpa API key
        $this->actingAs($this->admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_desa' => 'Desa Maju',
                'kabupaten' => 'Kabupaten Semarang',
                'kecamatan' => 'Ungaran Timur',
                'map_provider' => 'esri_street',
                'kop_surat_html' => '<div style="text-align:center;"><strong>PEMERINTAH KABUPATEN SEMARANG</strong></div><script>alert(1)</script>',
            ])
            ->assertRedirect(route('admin.pengaturan.edit'));

        $this->assertSame('esri_street', (string) Pengaturan::getValue('map_provider'));
        $savedKop = (string) Pengaturan::getValue('kop_surat_html');
        $this->assertStringContainsString('PEMERINTAH KABUPATEN SEMARANG', $savedKop);
        $this->assertStringNotContainsString('<script>', $savedKop);

        // Blog berita dengan WYSIWYG aman dari XSS
        $this->actingAs($this->admin)
            ->post(route('admin.berita.store'), [
                'judul' => 'Musyawarah Perencanaan Desa 2026',
                'tipe' => 'berita',
                'published_at' => now()->subMinute()->format('Y-m-d\TH:i'),
                'isi' => '<h2>Ringkasan Rapat</h2><p>Pembangunan jalan desa segera dilaksanakan.</p><script>bad()</script>',
            ])
            ->assertRedirect(route('admin.berita.index'));

        $post = Berita::where('judul', 'Musyawarah Perencanaan Desa 2026')->firstOrFail();
        $this->get(route('publik.informasi.detail', $post->slug))
            ->assertOk()
            ->assertSee('Ringkasan Rapat')
            ->assertDontSee('<script>');

        // Seeder Aparatur Desa idempoten & bagan 3 cabang tampil
        $this->seed(AparaturDesaSeeder::class);
        $this->seed(AparaturDesaSeeder::class);
        $this->assertGreaterThanOrEqual(11, AparaturDesa::count());

        $this->actingAs($this->admin)
            ->get(route('admin.aparatur.index'))
            ->assertOk()
            ->assertSee('Bagan Cabang Pemerintahan Desa')
            ->assertSee('Sekretariat Desa')
            ->assertSee('Pelaksana Teknis (Kasi)')
            ->assertSee('Pelaksana Kewilayahan')
            ->assertSee('H. Sudirman, S.Sos.');
    }

    public function test_admin_wilayah_does_not_crash_when_optional_roles_missing_in_db(): void
    {
        \Spatie\Permission\Models\Role::whereIn('name', ['kepala_dusun', 'ketua_rw'])->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->admin)->get(route('admin.wilayah.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.wilayah.create'))->assertOk();
    }
}
