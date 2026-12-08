<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\Berita;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\LaporanProgress;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublikDetailPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_informasi_detail_displays_clear_metadata_cover_and_related_items(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('berita/hero-poskesdes.jpg', 'img-main');
        Storage::disk('public')->put('berita/related-agenda.jpg', 'img-rel');

        $author = User::factory()->create(['name' => 'Admin Portal Desa']);

        $main = Berita::create([
            'judul' => 'Peresmian Poskesdes Baru Desa',
            'slug' => 'peresmian-poskesdes-baru-desa',
            'ringkasan' => 'Fasilitas kesehatan desa resmi beroperasi untuk warga.',
            'isi' => '<p>Layanan kesehatan tingkat desa kini tersedia setiap hari kerja.</p>',
            'foto' => 'berita/hero-poskesdes.jpg',
            'tipe' => 'berita',
            'published_at' => now()->subHours(2),
            'user_id' => $author->id,
        ]);

        Berita::create([
            'judul' => 'Jadwal Kerja Bakti Minggu Ini',
            'slug' => 'jadwal-kerja-bakti-minggu-ini',
            'ringkasan' => 'Gotong royong bersih saluran air.',
            'isi' => '<p>Dimulai pukul 07.00 WIB.</p>',
            'foto' => 'berita/related-agenda.jpg',
            'tipe' => 'pengumuman',
            'published_at' => now()->subHour(),
            'user_id' => $author->id,
        ]);

        $this->get(route('publik.informasi.detail', $main->slug))
            ->assertOk()
            ->assertSee('Peresmian Poskesdes Baru Desa')
            ->assertSee('Ringkasan Informasi')
            ->assertSee('Ringkasan Publikasi')
            ->assertSee('Admin Portal Desa')
            ->assertSee('Informasi Lainnya')
            ->assertSee('Jadwal Kerja Bakti Minggu Ini')
            ->assertSee('hero-poskesdes.jpg')
            ->assertSee(route('sigap.chat'), false);
    }

    public function test_laporan_detail_displays_clear_metadata_photos_and_timeline_without_reporter_pii(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('laporan/awal-rusak.jpg', 'img-a');
        Storage::disk('public')->put('laporan/sesudah-perbaikan.jpg', 'img-b');

        $this->seed(KadesTestSeeder::class);

        $pelapor = User::factory()->create([
            'name' => 'Warga Rahasia Detail',
            'email' => 'warga.rahasia.detail@sigap.test',
            'no_hp' => '081122334455',
            'is_active' => true,
        ]);
        $pelapor->assignRole(RoleName::MASYARAKAT->value);

        $kategori = KategoriLaporan::query()->firstOrFail();
        $rt01 = Wilayah::where('kode', 'RT-01')->firstOrFail();

        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-DET-001',
            'user_id' => $pelapor->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt01->id,
            'judul' => 'Perbaikan Jalan Penghubung Dusun',
            'deskripsi' => 'Jalan amblas akibat hujan deras.',
            'alamat_lokasi' => 'Jl. Melati RT 01',
            'latitude' => -7.1520,
            'longitude' => 110.1420,
            'foto' => 'laporan/awal-rusak.jpg',
            'foto_sesudah' => 'laporan/sesudah-perbaikan.jpg',
            'catatan_rt' => 'Sudah dicek di lapangan.',
            'catatan_kades' => 'Segera perbaiki dengan material sirtu.',
            'status' => LaporanStatus::DIVALIDASI_KADES->value,
        ]);

        LaporanProgress::create([
            'laporan_id' => $laporan->id,
            'user_id' => $pelapor->id,
            'catatan' => 'Pekerjaan pengurukan selesai dilaksanakan.',
        ]);

        $response = $this->get(route('publik.laporan.detail', $laporan));

        $response->assertOk()
            ->assertViewHas('laporan', fn (Laporan $model): bool => ! $model->relationLoaded('user'))
            ->assertSee('LAP-DET-001')
            ->assertSee('Perbaikan Jalan Penghubung Dusun')
            ->assertSee('Pelapor Anonim')
            ->assertSee('Dokumentasi Lapangan')
            ->assertSee('awal-rusak.jpg')
            ->assertSee('sesudah-perbaikan.jpg')
            ->assertSee('Catatan & Progres Penanganan')
            ->assertSee('Pekerjaan pengurukan selesai dilaksanakan.')
            ->assertDontSee('Warga Rahasia Detail')
            ->assertDontSee('081122334455');
    }
}
