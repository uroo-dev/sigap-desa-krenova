<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MapPhotoHoverTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $kades;

    private User $warga;

    private KategoriLaporan $kategori;

    private Wilayah $rt01;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);

        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
        $this->warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $this->kategori = KategoriLaporan::query()->firstOrFail();
        $this->rt01 = Wilayah::where('kode', 'RT-01')->firstOrFail();
    }

    public function test_resolved_foto_url_resolves_primary_and_verification_photos(): void
    {
        Storage::disk('public')->put('laporan/jalan-retak.jpg', 'img-primary');
        Storage::disk('public')->put('laporan/verifikasi-rt.jpg', 'img-verif');

        $withPrimary = Laporan::create([
            'nomor_laporan' => 'LAP-IMG-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt01->id,
            'judul' => 'Jalan Utama Retak',
            'deskripsi' => 'Retakan sepanjang 5 meter.',
            'latitude' => -7.1511,
            'longitude' => 110.1411,
            'foto' => 'laporan/jalan-retak.jpg',
            'status' => LaporanStatus::BARU->value,
        ]);

        $withVerifOnly = Laporan::create([
            'nomor_laporan' => 'LAP-IMG-002',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt01->id,
            'judul' => 'Drainase Tersumbat',
            'deskripsi' => 'Saluran air penuh sedimen.',
            'latitude' => -7.1512,
            'longitude' => 110.1412,
            'foto' => null,
            'foto_verifikasi' => ['laporan/verifikasi-rt.jpg'],
            'status' => LaporanStatus::DALAM_PROSES->value,
        ]);

        $withoutPhoto = Laporan::create([
            'nomor_laporan' => 'LAP-IMG-003',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt01->id,
            'judul' => 'Tanpa Lampiran Foto',
            'deskripsi' => 'Laporan teks tanpa foto.',
            'latitude' => -7.1513,
            'longitude' => 110.1413,
            'status' => LaporanStatus::BARU->value,
        ]);

        $this->assertStringContainsString('jalan-retak.jpg', (string) $withPrimary->resolvedFotoUrl());
        $this->assertStringContainsString('verifikasi-rt.jpg', (string) $withVerifOnly->resolvedFotoUrl());
        $this->assertNull($withoutPhoto->resolvedFotoUrl());
    }

    public function test_all_issue_maps_expose_foto_url_and_hover_tooltip_hook(): void
    {
        Storage::disk('public')->put('laporan/lubang-raya.jpg', 'img-data');
        Storage::disk('public')->put('laporan/baru-rt.jpg', 'img-rt-data');

        $rahasiaWarga = User::factory()->create([
            'name' => 'Rahasia Pelapor Anonim',
            'email' => 'rahasia.hover@sigap.test',
            'no_hp' => '089876543210',
            'is_active' => true,
        ]);
        $rahasiaWarga->assignRole(RoleName::MASYARAKAT->value);

        $publicIssue = Laporan::create([
            'nomor_laporan' => 'LAP-MAP-PUB',
            'user_id' => $rahasiaWarga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt01->id,
            'judul' => 'Aspal Berlubang Depan Balai',
            'deskripsi' => 'Lubang cukup dalam membahayakan pengendara.',
            'latitude' => -7.1525,
            'longitude' => 110.1425,
            'foto' => 'laporan/lubang-raya.jpg',
            'status' => LaporanStatus::DALAM_PROSES->value,
        ]);

        $newRtIssue = Laporan::create([
            'nomor_laporan' => 'LAP-MAP-BARU',
            'user_id' => $rahasiaWarga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt01->id,
            'judul' => 'Gorong-gorong Ambles RT 01',
            'deskripsi' => 'Baru masuk untuk diperiksa RT.',
            'latitude' => -7.1535,
            'longitude' => 110.1435,
            'foto' => 'laporan/baru-rt.jpg',
            'status' => LaporanStatus::BARU->value,
        ]);

        // 1. Peta Publik menampilkan laporan terverifikasi dengan foto_url + tooltip, tanpa laporan BARU atau PII pelapor
        $this->get(route('publik.peta'))
            ->assertOk()
            ->assertSee('layer-toggle-laporan')
            ->assertSee('bindIssueTooltip')
            ->assertSee('lubang-raya.jpg')
            ->assertSee('Aspal Berlubang Depan Balai')
            ->assertDontSee('Gorong-gorong Ambles RT 01')
            ->assertDontSee('Rahasia Pelapor Anonim')
            ->assertDontSee('089876543210');

        // 2. Detail Publik mini-map membawa bindIssueTooltip + foto_url
        $this->get(route('publik.laporan.detail', $publicIssue))
            ->assertOk()
            ->assertSee('bindIssueTooltip')
            ->assertSee('lubang-raya.jpg');

        // 3. Peta Kepala Desa (mode map) membawa foto_url + bindIssueTooltip
        $this->actingAs($this->kades)
            ->get(route('kades.laporan.index', ['view' => 'map', 'tab' => 'semua']))
            ->assertOk()
            ->assertSee('bindIssueTooltip')
            ->assertSee('lubang-raya.jpg');

        $this->actingAs($this->kades)
            ->get(route('kades.laporan.show', $publicIssue))
            ->assertOk()
            ->assertSee('bindIssueTooltip')
            ->assertSee('lubang-raya.jpg');

        // 4. Dashboard Ketua RT mini-map + detail RT mini-map membawa foto_url + bindIssueTooltip
        $this->actingAs($this->rt1)
            ->get(route('rt.dashboard'))
            ->assertOk()
            ->assertSee('bindIssueTooltip')
            ->assertSee('baru-rt.jpg');

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $newRtIssue))
            ->assertOk()
            ->assertSee('bindIssueTooltip')
            ->assertSee('baru-rt.jpg');

        // 5. Peta Masyarakat membawa foto_url + bindIssueTooltip
        $this->actingAs($this->warga)
            ->get(route('masyarakat.peta.index'))
            ->assertOk()
            ->assertSee('bindIssueTooltip')
            ->assertSee('lubang-raya.jpg');

        $this->actingAs($this->warga)
            ->getJson(route('masyarakat.peta.data', ['scope' => 'publik']))
            ->assertOk()
            ->assertJsonFragment([
                'nomor_laporan' => 'LAP-MAP-PUB',
                'foto_url' => Storage::disk('public')->url('laporan/lubang-raya.jpg'),
            ]);
    }
}
