<?php

namespace Tests\Feature\Master;

use App\Enums\JabatanAparatur;
use App\Enums\RoleName;
use App\Livewire\Admin\FasilitasTable;
use App\Models\AparaturDesa;
use App\Models\FasilitasDesa;
use App\Models\StrukturJabatan;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StrukturJabatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AparaturFasilitasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $rt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
    }

    public function test_admin_can_crud_aparatur_desa_with_photo_sk_and_soft_delete(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $warga = Warga::create([
            'rt_id' => $this->rt->id,
            'nik' => '3301010101800007',
            'nama_lengkap' => 'Sutrisno, S.Sos',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1980-01-01',
        ]);

        $this->actingAs($this->admin)->get(route('admin.aparatur.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.aparatur.create'))->assertOk();

        $this->actingAs($this->admin)->post(route('admin.aparatur.store'), [
            'nama_lengkap' => 'Sutrisno, S.Sos',
            'jabatan' => JabatanAparatur::SEKRETARIS_DESA->value,
            'nip' => '198001012005011007',
            'nik' => '3301010101800007',
            'wilayah_id' => $this->rt->id,
            'no_hp' => '081299998888',
            'email' => 'sekdes@sigap.test',
            'masa_jabatan_mulai' => '2022-01-01',
            'masa_jabatan_selesai' => '2028-01-01',
            'status' => 'aktif',
            'foto' => UploadedFile::fake()->image('sekdes.jpg', 300, 400),
            'sk_pengangkatan' => UploadedFile::fake()->create('sk-sekdes.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('admin.aparatur.index'));

        $aparatur = AparaturDesa::firstOrFail();
        $this->assertSame(JabatanAparatur::SEKRETARIS_DESA, $aparatur->jabatan);
        $this->assertSame($warga->id, $aparatur->warga_id);
        Storage::disk('public')->assertExists($aparatur->foto);
        Storage::disk('local')->assertExists($aparatur->sk_pengangkatan);

        // Unduh SK PDF diotorisasi
        $this->actingAs($this->admin)->get(route('admin.aparatur.sk', $aparatur))->assertOk();

        $masyarakat = User::factory()->create();
        $masyarakat->assignRole(RoleName::MASYARAKAT->value);
        $this->actingAs($masyarakat)->get(route('admin.aparatur.index'))->assertForbidden();
        $this->actingAs($masyarakat)->get(route('admin.aparatur.sk', $aparatur))->assertForbidden();

        // Update & SoftDelete
        $this->actingAs($this->admin)->put(route('admin.aparatur.update', $aparatur), [
            'nama_lengkap' => 'Sutrisno, S.Sos, M.Si',
            'jabatan' => JabatanAparatur::SEKRETARIS_DESA->value,
            'status' => 'tidak_aktif',
        ])->assertRedirect(route('admin.aparatur.index'));

        $this->assertDatabaseHas('aparatur_desa', [
            'id' => $aparatur->id,
            'nama_lengkap' => 'Sutrisno, S.Sos, M.Si',
            'status' => 'tidak_aktif',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.aparatur.destroy', $aparatur))->assertRedirect();
        $this->assertSoftDeleted('aparatur_desa', ['id' => $aparatur->id]);
    }

    public function test_fasilitas_supports_expanded_categories_required_coords_and_gallery(): void
    {
        Storage::fake('public');

        // Koordinat wajib diisi
        Livewire::actingAs($this->admin)
            ->test(FasilitasTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Masjid Agung Al-Ikhlas')
            ->set('kategori', 'masjid')
            ->call('save')
            ->assertHasErrors(['latitude', 'longitude']);

        // Simpan lengkap dengan RT, kondisi, kepemilikan, tahun, dan galeri foto
        Livewire::actingAs($this->admin)
            ->test(FasilitasTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Masjid Agung Al-Ikhlas')
            ->set('kategori', 'masjid')
            ->set('rt_id', (string) $this->rt->id)
            ->set('kondisi', 'baik')
            ->set('status_kepemilikan', 'milik_desa')
            ->set('tahun_dibangun', '2019')
            ->set('penanggung_jawab', 'Takmir H. Ahmad')
            ->set('kontak', '081344445555')
            ->set('latitude', '-7.1515')
            ->set('longitude', '110.1415')
            ->set('galeri', [
                UploadedFile::fake()->image('masjid-1.jpg'),
                UploadedFile::fake()->image('masjid-2.jpg'),
            ])
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $fasilitas = FasilitasDesa::where('nama', 'Masjid Agung Al-Ikhlas')->firstOrFail();
        $this->assertSame('masjid', $fasilitas->kategori);
        $this->assertSame($this->rt->id, $fasilitas->rt_id);
        $this->assertSame(2019, $fasilitas->tahun_dibangun);
        $this->assertCount(2, $fasilitas->foto_galeri);

        $this->get(route('publik.peta'))
            ->assertOk()
            ->assertSee('Masjid Agung Al-Ikhlas');
    }

    public function test_admin_can_crud_struktur_jabatan_and_assign_aparatur_syncs_to_public_bagan(): void
    {
        $this->seed(StrukturJabatanSeeder::class);

        // 1. Tambah jabatan baru (custom slot) ke struktur bagan
        $this->actingAs($this->admin)->post(route('admin.aparatur.jabatan.store'), [
            'nama' => 'Operator Sistem SIGAP',
            'bagian' => 'tambahan',
            'urutan' => 15,
            'tampil_di_bagan' => '1',
            'aktif' => '1',
            'keterangan' => 'Pengelola data layanan digital desa',
        ])->assertRedirect(route('admin.aparatur.index'));

        $slot = StrukturJabatan::where('nama', 'Operator Sistem SIGAP')->firstOrFail();

        // 2. Perbarui nama jabatan melalui CRUD struktur
        $this->actingAs($this->admin)->put(route('admin.aparatur.jabatan.update', $slot), [
            'nama' => 'Operator Layanan Digital',
            'bagian' => 'sekretariat',
            'urutan' => 6,
            'tampil_di_bagan' => '1',
            'aktif' => '1',
        ])->assertRedirect(route('admin.aparatur.index'));

        $slot->refresh();
        $this->assertSame('Operator Layanan Digital', $slot->nama);
        $this->assertSame('sekretariat', $slot->bagian);

        // 3. Isi jabatan tersebut dengan data aparatur baru
        $this->actingAs($this->admin)->post(route('admin.aparatur.store'), [
            'nama_lengkap' => 'Raka Pratama, S.Kom.',
            'struktur_jabatan_id' => $slot->id,
            'nip' => '199501012024011009',
            'no_hp' => '081200099988',
            'email' => 'operator.private@sigap.test',
            'status' => 'aktif',
        ])->assertRedirect(route('admin.aparatur.index'));

        // Slot yang masih dipakai aparatur aktif tidak boleh sembarangan dihapus
        $this->actingAs($this->admin)
            ->delete(route('admin.aparatur.jabatan.destroy', $slot))
            ->assertSessionHas('error');

        // 4. Langsung terstruktur di bagan Admin & Publik tanpa bocor data pribadi
        $this->actingAs($this->admin)
            ->get(route('admin.aparatur.index'))
            ->assertOk()
            ->assertSee('Operator Layanan Digital')
            ->assertSee('Raka Pratama, S.Kom.');

        $publicHtml = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Operator Layanan Digital', $publicHtml);
        $this->assertStringContainsString('Raka Pratama, S.Kom.', $publicHtml);
        $this->assertStringNotContainsString('199501012024011009', $publicHtml);
        $this->assertStringNotContainsString('081200099988', $publicHtml);
        $this->assertStringNotContainsString('operator.private@sigap.test', $publicHtml);

        // 5. Slot kosong dapat dihapus bersih
        $slotKosong = StrukturJabatan::create([
            'kode' => 'jabatan_uji_hapus',
            'nama' => 'Jabatan Uji Hapus',
            'bagian' => 'tambahan',
        ]);
        $this->actingAs($this->admin)
            ->delete(route('admin.aparatur.jabatan.destroy', $slotKosong))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('struktur_jabatan', ['id' => $slotKosong->id]);
    }
}
