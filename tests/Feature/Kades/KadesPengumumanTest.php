<?php

namespace Tests\Feature\Kades;

use App\Models\PengumumanDesa;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadesPengumumanTest extends TestCase
{
    use RefreshDatabase;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_kades_can_view_create_edit_and_delete_pengumuman_with_xss_sanitization(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.informasi.index'))
            ->assertOk()
            ->assertSee('Kelola Pengumuman Resmi Kades');

        $this->actingAs($this->kades)
            ->get(route('kades.pengumuman.index'))
            ->assertOk()
            ->assertSee('Gotong Royong Bersih Desa Bulan Ini')
            ->assertSee('Buat Pengumuman');

        $this->actingAs($this->kades)
            ->get(route('kades.pengumuman.create'))
            ->assertOk()
            ->assertSee('Publikasikan Pengumuman')
            ->assertDontSee('rtBox.__x', false);

        $rt01 = Wilayah::rt()->where('kode', 'RT-01')->firstOrFail();

        // Negative validation: tipe rt wajib pilih rt_id
        $this->actingAs($this->kades)
            ->post(route('kades.pengumuman.store'), [
                'judul' => 'Rapat Warga RT 01',
                'isi' => '<p>Jadwal rapat malam ini.</p>',
                'tipe' => 'rt',
                'rt_id' => '',
            ])
            ->assertSessionHasErrors('rt_id');

        // Happy path: simpan pengumuman dengan sanitasi XSS
        $this->actingAs($this->kades)
            ->post(route('kades.pengumuman.store'), [
                'judul' => 'Musyawarah Desa Persiapan Banjir',
                'isi' => '<p>Warga <strong>wajib hadir</strong> tepat waktu.</p><script>alert("xss")</script>',
                'tipe' => 'rt',
                'rt_id' => $rt01->id,
                'published_at' => now()->format('Y-m-d\TH:i'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('kades.pengumuman.index'))
            ->assertSessionHas('success');

        $created = PengumumanDesa::where('judul', 'Musyawarah Desa Persiapan Banjir')->firstOrFail();
        $this->assertSame($rt01->id, $created->rt_id);
        $this->assertStringContainsString('<strong>wajib hadir</strong>', $created->isi);
        $this->assertStringNotContainsString('<script>', $created->isi);

        // Edit & nonaktifkan
        $this->actingAs($this->kades)
            ->get(route('kades.pengumuman.edit', $created))
            ->assertOk()
            ->assertSee('Simpan Perubahan')
            ->assertDontSee('rtBox.__x', false);

        $this->actingAs($this->kades)
            ->put(route('kades.pengumuman.update', $created), [
                'judul' => 'Musyawarah Desa Direvisi',
                'isi' => '<p>Diundur menjadi hari Minggu.</p>',
                'tipe' => 'semua',
                'rt_id' => $rt01->id,
                'is_active' => '0',
            ])
            ->assertRedirect(route('kades.pengumuman.index'));

        $created->refresh();
        $this->assertSame('Musyawarah Desa Direvisi', $created->judul);
        $this->assertNull($created->rt_id);
        $this->assertFalse($created->is_active);

        // Pengumuman nonaktif tetap muncul pada daftar manajemen Kades
        $this->actingAs($this->kades)
            ->get(route('kades.pengumuman.index'))
            ->assertOk()
            ->assertSee('Musyawarah Desa Direvisi')
            ->assertSee('Nonaktif');

        // Hapus pengumuman
        $this->actingAs($this->kades)
            ->delete(route('kades.pengumuman.destroy', $created))
            ->assertRedirect(route('kades.pengumuman.index'));

        $this->assertDatabaseMissing('pengumuman_desa', ['id' => $created->id]);
    }

    public function test_non_kades_is_forbidden_from_kades_pengumuman_routes(): void
    {
        $warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $this->actingAs($warga)
            ->get(route('kades.pengumuman.index'))
            ->assertForbidden();
    }

    public function test_missing_pengumuman_permission_in_existing_database_auto_syncs_without_crashing(): void
    {
        \Spatie\Permission\Models\Permission::where('name', 'like', 'kades.pengumuman.%')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        \Illuminate\Support\Facades\Cache::flush();

        $this->actingAs($this->kades)
            ->get(route('kades.masyarakat.index'))
            ->assertOk();

        $this->actingAs($this->kades)
            ->get(route('kades.pengumuman.index'))
            ->assertOk();

        $this->assertDatabaseHas('permissions', ['name' => 'kades.pengumuman.view']);
    }
}
