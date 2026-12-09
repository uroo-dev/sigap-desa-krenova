<?php

namespace Tests\Feature;

use App\Enums\JabatanAparatur;
use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Models\AparaturDesa;
use App\Models\Berita;
use App\Models\FasilitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\PengumumanDesa;
use App\Models\PotensiDesa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_kabar_agenda_coverflow_carousel_with_latest_published_berita(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        for ($i = 1; $i <= 8; $i++) {
            Berita::create([
                'judul' => 'Kabar Desa Nomor '.$i,
                'slug' => 'kabar-desa-nomor-'.$i,
                'isi' => 'Isi kabar desa nomor '.$i,
                'tipe' => $i % 2 === 0 ? 'agenda' : 'berita',
                'published_at' => now()->subMinutes($i),
                'user_id' => $admin->id,
            ]);
        }

        Berita::create([
            'judul' => 'Kabar Terjadwal',
            'slug' => 'kabar-terjadwal',
            'isi' => 'Akan terbit nanti.',
            'tipe' => 'pengumuman',
            'published_at' => now()->addDay(),
            'user_id' => $admin->id,
        ]);
        Berita::create([
            'judul' => 'Kabar Draf',
            'slug' => 'kabar-draf',
            'isi' => 'Belum dipublikasikan.',
            'tipe' => 'berita',
            'published_at' => null,
            'user_id' => $admin->id,
        ]);

        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('id="kabar-agenda-coverflow"', $html);
        $this->assertStringContainsString('data-coverflow-track', $html);
        $this->assertStringContainsString('class="coverflow-card', $html);
        $this->assertSame(6, substr_count($html, 'data-coverflow-card'));
        $this->assertStringContainsString('data-pos="0"', $html);
        $this->assertStringContainsString('data-pos="-1"', $html);
        $this->assertStringContainsString('data-pos="-2"', $html);
        $this->assertStringContainsString('data-pos="1"', $html);
        $this->assertStringContainsString('data-pos="2"', $html);
        $this->assertStringContainsString('aria-current="true"', $html);
        $this->assertLessThan(strpos($html, 'Kabar Desa Nomor 6'), strpos($html, 'Kabar Desa Nomor 1'));
        $this->assertStringNotContainsString('Kabar Terjadwal', $html);
        $this->assertStringNotContainsString('Kabar Draf', $html);
    }

    public function test_home_shows_empty_state_when_no_published_kabar_agenda(): void
    {
        $this->seed(RoleSeeder::class);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Belum ada informasi dipublikasikan', $html);
        $this->assertStringNotContainsString('data-coverflow-card', $html);
    }

    public function test_home_renders_laporan_publik_cards_above_kabar_agenda(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $kategori = KategoriLaporan::create(['nama' => 'Jalan', 'slug' => 'jalan']);

        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-KDS-001',
            'user_id' => $admin->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt->id,
            'judul' => 'Jalan Berlubang di Pertigaan Krajan',
            'deskripsi' => 'Aspal berlubang sedalam 20 cm dan membahayakan pengendara motor saat hujan.',
            'alamat_lokasi' => 'Pertigaan Krajan',
            'latitude' => -7.15,
            'longitude' => 110.14,
            'status' => LaporanStatus::DIAJUKAN_KE_KADES->value,
        ]);

        Laporan::create([
            'nomor_laporan' => 'LAP-KDS-999',
            'user_id' => $admin->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt->id,
            'judul' => 'Laporan Belum Verifikasi',
            'deskripsi' => 'Masih baru.',
            'latitude' => -7.15,
            'longitude' => 110.14,
            'status' => LaporanStatus::BARU->value,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('id="laporan-publik-heading"', $html);
        $this->assertLessThan(strpos($html, 'id="kabar-agenda-heading"'), strpos($html, 'id="laporan-publik-heading"'));

        $this->assertStringContainsString('LAP-KDS-001', $html);
        $this->assertStringContainsString('Diajukan ke Kepala Desa', $html);
        $this->assertStringContainsString('Jalan Berlubang di Pertigaan Krajan', $html);
        $this->assertStringContainsString('Aspal berlubang sedalam 20 cm', $html);
        $this->assertStringContainsString(route('publik.laporan.detail', $laporan), $html);
        $this->assertStringContainsString(route('publik.laporan'), $html);
        $this->assertStringContainsString('Lihat Semua Laporan', $html);
        $this->assertStringNotContainsString('Laporan Belum Verifikasi', $html);
        $this->assertStringNotContainsString('LAP-KDS-999', $html);
    }

    public function test_home_renders_wilayah_counts_desa_metrics_and_active_jajaran_without_pii(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $desa = Wilayah::create(['tipe' => 'desa', 'nama' => 'Desa Maju Makmur', 'kode' => 'DS-01']);
        $dusun = Wilayah::create(['tipe' => 'dusun', 'nama' => 'Dusun Krajan', 'kode' => 'DSN-01', 'parent_id' => $desa->id]);
        $rw = Wilayah::create(['tipe' => 'rw', 'nama' => 'RW 01', 'kode' => 'RW-01', 'parent_id' => $dusun->id, 'dusun_id' => $dusun->id]);
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01 Krajan', 'kode' => 'RT-01', 'parent_id' => $rw->id, 'dusun_id' => $dusun->id]);

        $keluarga = Keluarga::create(['no_kk' => '3301010101019999', 'rt_id' => $rt->id, 'alamat' => 'Jl. Raya Krajan']);
        Warga::create([
            'keluarga_id' => $keluarga->id,
            'rt_id' => $rt->id,
            'nik' => '3301010101019998',
            'nama_lengkap' => 'Warga Uji Landing',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1992-05-05',
            'alamat' => 'Jl. Raya Krajan',
        ]);

        FasilitasDesa::create([
            'nama' => 'Balai Desa Maju Makmur',
            'kategori' => 'kantor_desa',
            'rt_id' => $rt->id,
            'latitude' => -7.151,
            'longitude' => 110.141,
        ]);

        PotensiDesa::create([
            'nama' => 'Agro Wisata Kopi Desa',
            'tipe' => 'wisata',
            'aktif' => true,
        ]);

        $jenisSurat = JenisSurat::create([
            'nama' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'kode_klasifikasi' => '470',
            'aktif' => true,
        ]);

        Surat::create([
            'nomor_surat' => '001/SKD/2026',
            'user_id' => $admin->id,
            'jenis_surat_id' => $jenisSurat->id,
            'rt_id' => $rt->id,
            'status' => SuratStatus::DITERBITKAN->value,
        ]);

        AparaturDesa::create([
            'nama_lengkap' => 'H. Slamet Raharjo',
            'jabatan' => JabatanAparatur::KEPALA_DESA->value,
            'nip' => '197001012000011001',
            'no_hp' => '081999888777',
            'email' => 'kades.private@sigap.test',
            'status' => 'aktif',
        ]);

        AparaturDesa::create([
            'nama_lengkap' => 'Bambang Hermawan',
            'jabatan' => JabatanAparatur::KETUA_RT->value,
            'wilayah_id' => $rt->id,
            'status' => 'aktif',
        ]);

        AparaturDesa::create([
            'nama_lengkap' => 'Pejabat Nonaktif',
            'jabatan' => JabatanAparatur::STAF->value,
            'status' => 'nonaktif',
        ]);

        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Kepala Keluarga', $html);
        $this->assertStringContainsString('Jumlah Dusun', $html);
        $this->assertStringContainsString('Jumlah RW', $html);
        $this->assertStringContainsString('Jumlah RT', $html);
        $this->assertStringContainsString('Potensi Desa', $html);
        $this->assertStringContainsString('Surat Diterbitkan', $html);
        $this->assertStringContainsString('Dusun Krajan', $html);
        $this->assertStringContainsString('1 RW', $html);
        $this->assertStringContainsString('1 RT', $html);
        $this->assertStringContainsString('H. Slamet Raharjo', $html);
        $this->assertStringContainsString('Kepala Desa', $html);
        $this->assertStringContainsString('Bambang Hermawan', $html);
        $this->assertStringContainsString('RT 01 Krajan', $html);

        // Pastikan aparatur nonaktif dan data pribadi pejabat tidak pernah bocor ke halaman publik
        $this->assertStringNotContainsString('Pejabat Nonaktif', $html);
        $this->assertStringNotContainsString('081999888777', $html);
        $this->assertStringNotContainsString('kades.private@sigap.test', $html);
        $this->assertStringNotContainsString('197001012000011001', $html);
    }

    public function test_public_pages_render_batik_background_without_particles(): void
    {
        foreach ([route('home'), route('publik.peta'), route('publik.informasi'), route('publik.laporan')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('sigap-batik-surface', $html);
            $this->assertStringContainsString('batik-bg.jpg', $html);
            $this->assertStringNotContainsString('sigap-particles', $html);
        }
    }

    public function test_home_footer_renders_full_bleed_without_plain_top_gap(): void
    {
        $this->seed(RoleSeeder::class);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('<footer class="relative z-0 mt-0 w-full"', $html);
        $this->assertStringNotContainsString('rounded-t-[1.5rem] sm:rounded-t-[2rem]', $html);
        $this->assertStringContainsString('footer.jpg', $html);
        $this->assertStringContainsString('-mb-10 sm:-mb-16', $html);
        $this->assertStringContainsString('Tim Developer', $html);
        $this->assertStringContainsString('Klik Untuk Lihat Detail', $html);
        $this->assertStringContainsString('sigap-developer-modal-title', $html);
        $this->assertStringContainsString('SehariJadi', $html);
        $this->assertStringContainsString('images/developer/seharijadi.jpg', $html);
        $this->assertStringContainsString('touch-none', $html);
        $this->assertStringNotContainsString('Laravel · Livewire · Tailwind CSS · GIS &amp; AI', $html);
        $this->assertStringNotContainsString('dimaseuro0706@gmail.com', $html);
    }

    public function test_home_renders_aligned_pengumuman_cards_with_read_more_links(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $pengumuman = PengumumanDesa::create([
            'judul' => 'Gebyar Pasar Murah & Donor Darah',
            'isi' => 'Pemerintah desa menggelar kegiatan sosial di balai desa.',
            'tipe' => 'semua',
            'published_by' => $admin->id,
            'published_at' => now()->subMinutes(10),
            'is_active' => true,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('id="pengumuman-desa-heading"', $html);
        $this->assertStringContainsString(route('publik.pengumuman.detail', $pengumuman), $html);
        $this->assertStringContainsString('Baca Selengkapnya', $html);
        $this->assertStringContainsString('flex items-stretch md:grid md:grid-cols-2 lg:grid-cols-3', $html);
        $this->assertStringContainsString('mt-auto pt-4', $html);
    }
}
