<?php

namespace Tests\Feature\Master;

use App\Enums\RoleName;
use App\Livewire\Admin\WilayahTable;
use App\Models\KategoriLaporan;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WilayahHierarchyGisTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_wilayah_hierarchy_enforces_desa_dusun_rw_rt_and_auto_computes_counts(): void
    {
        $desa = Wilayah::create(['tipe' => 'desa', 'nama' => 'Desa Maju', 'kode' => 'DESA-M']);
        $dusun = Wilayah::create(['parent_id' => $desa->id, 'tipe' => 'dusun', 'nama' => 'Dusun Krajan', 'kode' => 'DSN-K', 'luas_ha' => 145.5]);
        $rw = Wilayah::create(['parent_id' => $dusun->id, 'dusun_id' => $dusun->id, 'tipe' => 'rw', 'nama' => 'RW 01', 'kode' => 'RW-K1']);

        // Invalid: RW langsung ke Desa harus ditolak
        $this->actingAs($this->admin)
            ->post(route('admin.wilayah.store'), [
                'tipe' => 'rw',
                'parent_id' => $desa->id,
                'nama' => 'RW Yatim',
                'kode' => 'RW-ERR',
            ])
            ->assertSessionHasErrors('parent_id');

        // Invalid: RT langsung ke Dusun harus ditolak
        $this->actingAs($this->admin)
            ->post(route('admin.wilayah.store'), [
                'tipe' => 'rt',
                'parent_id' => $dusun->id,
                'nama' => 'RT Yatim',
                'kode' => 'RT-ERR',
            ])
            ->assertSessionHasErrors('parent_id');

        // Valid: RT di bawah RW otomatis mengisi dusun_id
        $polygon = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[[110.14, -7.15], [110.15, -7.15], [110.15, -7.16], [110.14, -7.16], [110.14, -7.15]]],
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.wilayah.store'), [
                'tipe' => 'rt',
                'parent_id' => $rw->id,
                'nama' => 'RT 01 Krajan',
                'kode' => 'RT-K1',
                'nama_ketua' => 'Pak Hartono',
                'luas_ha' => 12.25,
                'geojson' => $polygon,
            ])
            ->assertRedirect(route('admin.wilayah.index'));

        $rt = Wilayah::where('kode', 'RT-K1')->firstOrFail();
        $this->assertSame($dusun->id, $rt->dusun_id);
        $this->assertSame('Pak Hartono', $rt->nama_ketua);
        $this->assertSame([$rt->id], $dusun->descendantRtIds());

        $kk = Keluarga::create(['no_kk' => '3301010101020001', 'rt_id' => $rt->id]);
        Warga::create([
            'keluarga_id' => $kk->id,
            'rt_id' => $rt->id,
            'nik' => '3301010101900011',
            'nama_lengkap' => 'Warga Krajan',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
        ]);

        Livewire::actingAs($this->admin)
            ->test(WilayahTable::class)
            ->assertSee('1 warga')
            ->assertSee('1 KK')
            ->assertSee('Pak Hartono');

        // Export GeoJSON per wilayah
        $geoResponse = $this->actingAs($this->admin)->get(route('admin.wilayah.geojson', $rt));
        $geoResponse->assertOk();
        $geoJson = json_decode($geoResponse->getContent(), true);
        $this->assertSame('Feature', $geoJson['type']);
        $this->assertSame('RT-K1', $geoJson['properties']['kode']);
        $this->assertSame('Polygon', $geoJson['geometry']['type']);

        // Wilayah tanpa GeoJSON mengembalikan 404 saat export
        $this->actingAs($this->admin)
            ->get(route('admin.wilayah.geojson', $dusun))
            ->assertNotFound();

        // Peta publik memuat kontrol layer Dusun/RW/RT/Fasilitas/Potensi
        $this->get(route('publik.peta'))
            ->assertOk()
            ->assertSee('Dusun (1)')
            ->assertSee('RT (1)')
            ->assertSee('RT 01 Krajan');
    }

    public function test_admin_gis_boundaries_are_shared_across_masyarakat_rt_kades_and_publik_maps(): void
    {
        $desa = Wilayah::create([
            'tipe' => 'desa',
            'nama' => 'Desa Melati',
            'kode' => 'DS-MLT',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[[110.13, -7.14], [110.16, -7.14], [110.16, -7.17], [110.13, -7.17], [110.13, -7.14]]],
            ],
        ]);
        $rt = Wilayah::create([
            'tipe' => 'rt',
            'nama' => 'RT 05 Mawar',
            'kode' => 'RT-05',
            'parent_id' => $desa->id,
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[[110.14, -7.15], [110.15, -7.15], [110.15, -7.16], [110.14, -7.16], [110.14, -7.15]]],
            ],
        ]);

        $features = Wilayah::gisBoundaryFeatures();
        $this->assertCount(2, $features);
        $this->assertSame('desa', $features[0]['tipe']);
        $this->assertSame('rt', $features[1]['tipe']);

        $warga = User::factory()->create(['is_active' => true, 'rt_id' => $rt->id]);
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $rtUser = User::factory()->create(['is_active' => true, 'rt_id' => $rt->id]);
        $rtUser->assignRole(RoleName::KETUA_RT->value);

        $kades = User::factory()->create(['is_active' => true]);
        $kades->assignRole(RoleName::KEPALA_DESA->value);

        $kategori = KategoriLaporan::create(['nama' => 'Jalan Rusak', 'slug' => 'jalan-rusak', 'aktif' => true]);
        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-GIS-001',
            'user_id' => $warga->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt->id,
            'judul' => 'Uji Peta Batas GIS',
            'deskripsi' => 'Uji overlay poligon GIS di semua peta.',
            'latitude' => -7.155,
            'longitude' => 110.145,
            'status' => 'dalam_proses',
        ]);

        foreach ([
            [$warga, route('masyarakat.laporan.create')],
            [$warga, route('masyarakat.peta.index')],
            [$warga, route('masyarakat.laporan-saya.show', $laporan)],
            [$rtUser, route('rt.dashboard')],
            [$rtUser, route('rt.laporan.show', $laporan)],
            [$kades, route('kades.laporan.index', ['view' => 'map'])],
            [$kades, route('kades.laporan.show', $laporan)],
        ] as [$actor, $url]) {
            $this->actingAs($actor)
                ->get($url)
                ->assertOk()
                ->assertSee('SigapGisBoundaries', false)
                ->assertSee('RT 05 Mawar', false);
        }

        $this->get(route('publik.laporan.detail', $laporan))
            ->assertOk()
            ->assertSee('SigapGisBoundaries', false)
            ->assertSee('RT 05 Mawar', false);
    }
}
