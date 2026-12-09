<?php

namespace Tests\Feature;

use App\Enums\AlurPersetujuanSurat;
use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Livewire\Admin\JenisSuratStudio;
use App\Livewire\Admin\JenisSuratTable;
use App\Models\JenisSurat;
use App\Models\Keluarga;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\SuratVerifikasi;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Services\SuratService;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SuratAlurPersetujuanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kades;

    private User $rt1User;

    private User $warga;

    private Wilayah $rt1;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->seed([RoleSeeder::class, PengaturanSeeder::class]);

        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $this->rt1 = Wilayah::create([
            'tipe' => 'rt',
            'nama' => 'RT 01',
            'kode' => 'RT-01',
        ]);

        $this->kades = User::factory()->create([
            'name' => 'Kepala Desa Uji',
            'email' => 'kades.alur@sigap.test',
            'is_active' => true,
        ]);
        $this->kades->assignRole(RoleName::KEPALA_DESA->value);

        $this->rt1User = User::factory()->create([
            'name' => 'Ketua RT 01 Uji',
            'email' => 'rt1.alur@sigap.test',
            'rt_id' => $this->rt1->id,
            'ttd_path' => 'ttd/rt-sample.png',
            'is_active' => true,
        ]);
        $this->rt1User->assignRole(RoleName::KETUA_RT->value);
        Storage::disk('public')->put('ttd/rt-sample.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        $this->warga = User::factory()->create([
            'name' => 'Warga Pemohon Uji',
            'email' => 'warga.alur@sigap.test',
            'rt_id' => $this->rt1->id,
            'is_active' => true,
        ]);
        $this->warga->assignRole(RoleName::MASYARAKAT->value);

        $kk = Keluarga::create([
            'no_kk' => '3301010101017777',
            'rt_id' => $this->rt1->id,
            'alamat' => 'Jl. Anggrek No. 12',
        ]);

        Warga::create([
            'user_id' => $this->warga->id,
            'keluarga_id' => $kk->id,
            'rt_id' => $this->rt1->id,
            'nik' => '3301010101017788',
            'nama_lengkap' => 'Warga Pemohon Uji',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1993-07-10',
            'tempat_lahir' => 'Semarang',
            'agama' => 'Islam',
            'pekerjaan' => 'Wiraswasta',
            'alamat' => 'Jl. Anggrek No. 12',
        ]);
    }

    public function test_admin_can_choose_approval_flow_in_controller_table_and_studio(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.jenis-surat.store'), [
                'nama' => 'Surat Khusus Kades',
                'kode_klasifikasi' => '474',
                'alur_persetujuan' => AlurPersetujuanSurat::KADES->value,
                'persyaratan' => ['Fotokopi KTP'],
            ])
            ->assertRedirect(route('admin.jenis-surat.index'));

        $jenisKades = JenisSurat::where('nama', 'Surat Khusus Kades')->firstOrFail();
        $this->assertSame(AlurPersetujuanSurat::KADES, $jenisKades->alurPersetujuan());
        $this->assertTrue($jenisKades->requiresKadesApproval());

        Livewire::actingAs($this->admin)
            ->test(JenisSuratTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Surat Pengantar Domisili RT')
            ->set('kode_klasifikasi', '470')
            ->set('alur_persetujuan', AlurPersetujuanSurat::RT->value)
            ->call('save')
            ->assertHasNoErrors();

        $jenisRt = JenisSurat::where('nama', 'Surat Pengantar Domisili RT')->firstOrFail();
        $this->assertSame(AlurPersetujuanSurat::RT, $jenisRt->alurPersetujuan());

        Livewire::actingAs($this->admin)
            ->test(JenisSuratStudio::class, ['jenis' => $jenisRt])
            ->set('alur_persetujuan', AlurPersetujuanSurat::KADES->value)
            ->call('saveStudio', '<p>Isi surat [[warga_nama]] untuk [[isian:keperluan]].</p>')
            ->assertHasNoErrors();

        $this->assertSame(AlurPersetujuanSurat::KADES, $jenisRt->fresh()->alurPersetujuan());
    }

    public function test_rt_only_letter_routes_to_rt_only_and_auto_publishes_on_rt_approve(): void
    {
        $jenisRt = JenisSurat::create([
            'nama' => 'Surat Pengantar RT Langsung Terbit',
            'slug' => 'surat-pengantar-rt-langsung-terbit',
            'kode_klasifikasi' => '470',
            'alur_persetujuan' => AlurPersetujuanSurat::RT->value,
            'persyaratan' => ['Fotokopi KTP'],
            'aktif' => true,
        ]);

        $this->actingAs($this->warga)
            ->post(route('masyarakat.surat.store', $jenisRt), [
                'rt_id' => $this->rt1->id,
                'pemohon' => [
                    'nama' => 'Warga Pemohon Uji',
                    'nik' => '3301010101017788',
                    'alamat' => 'Jl. Anggrek No. 12',
                ],
                'isian' => [
                    'keperluan' => 'Administrasi Sekolah',
                ],
                'checklist' => [0 => '1'],
                'berkas' => [0 => UploadedFile::fake()->image('ktp.jpg')],
            ])
            ->assertRedirect();

        $surat = Surat::latest('id')->firstOrFail();
        $this->assertSame(SuratStatus::DIAJUKAN, $surat->status);

        // Ketua RT menerima antrean & notifikasi; Kepala Desa tidak mendapat antrean menunggu
        $this->assertTrue(Notifikasi::where('user_id', $this->rt1User->id)->exists());
        $this->assertFalse(Notifikasi::where('user_id', $this->kades->id)->exists());

        $this->actingAs($this->rt1User)
            ->get(route('rt.surat.index', ['tab' => 'menunggu']))
            ->assertOk()
            ->assertSee('Surat Pengantar RT Langsung Terbit');

        $this->actingAs($this->kades)
            ->get(route('kades.surat.index', ['tab' => 'menunggu']))
            ->assertOk()
            ->assertDontSee('Warga Pemohon Uji');

        // RT menyetujui -> langsung DITERBITKAN dengan nomor surat, PDF, & QR Verifikasi tanpa melalui Kades
        $this->actingAs($this->rt1User)
            ->post(route('rt.surat.approve', $surat), [
                'catatan_rt' => 'Disetujui RT 01.',
            ])
            ->assertRedirect(route('rt.surat.show', $surat))
            ->assertSessionHas('success');

        $surat->refresh();
        $this->assertSame(SuratStatus::DITERBITKAN, $surat->status);
        $this->assertNotNull($surat->nomor_surat);
        $this->assertNotNull($surat->file_pdf);
        Storage::disk('public')->assertExists($surat->file_pdf);
        $this->assertFalse(Notifikasi::where('user_id', $this->kades->id)->where('judul', 'Surat Menunggu Persetujuan Kades')->exists());

        $verifikasi = SuratVerifikasi::where('surat_id', $surat->id)->firstOrFail();
        $this->get(route('verifikasi.show', ['token' => $verifikasi->token]))
            ->assertOk()
            ->assertSee('SAH')
            ->assertSee($surat->nomor_surat);

        $viewData = app(SuratService::class)->buildViewData($surat);
        $this->assertSame($this->rt1User->name, $viewData['namaRt']);

        // Warga langsung bisa mengunduh PDF resmi
        $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.pdf', $surat))
            ->assertOk();
    }

    public function test_kades_only_letter_skips_rt_completely_and_auto_publishes_on_kades_approve(): void
    {
        $jenisKades = JenisSurat::create([
            'nama' => 'Surat Keputusan Langsung Kades',
            'slug' => 'surat-keputusan-langsung-kades',
            'kode_klasifikasi' => '140',
            'alur_persetujuan' => AlurPersetujuanSurat::KADES->value,
            'persyaratan' => ['Fotokopi KTP'],
            'aktif' => true,
        ]);

        // Kirim via portal LayananSuratController::store (tanpa RT) dan Masyarakat PengajuanSuratController
        $this->actingAs($this->warga)
            ->post(route('surat.layanan.store', $jenisKades), [
                'rt_id' => $this->rt1->id,
                'pemohon' => [
                    'nama' => 'Warga Pemohon Uji',
                    'nik' => '3301010101017788',
                    'alamat' => 'Jl. Anggrek No. 12',
                ],
                'isian' => [
                    'keperluan' => 'Rekomendasi Izin Usaha',
                ],
            ])
            ->assertRedirect();

        $surat = Surat::latest('id')->firstOrFail();
        $this->assertSame(SuratStatus::MENUNGGU_KADES, $surat->status);

        // RT tidak melihat di daftar surat RT, tidak mendapat notifikasi, & dilarang memproses
        $this->assertFalse(Notifikasi::where('user_id', $this->rt1User->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $this->kades->id)->exists());

        $this->actingAs($this->rt1User)
            ->get(route('rt.surat.index', ['tab' => 'semua']))
            ->assertOk()
            ->assertDontSee('Surat Keputusan Langsung Kades');

        $this->actingAs($this->rt1User)
            ->get(route('rt.surat.show', $surat))
            ->assertForbidden();

        $this->actingAs($this->rt1User)
            ->post(route('rt.surat.approve', $surat))
            ->assertForbidden();

        // Kades melihat di antrean menunggu & ketika Kades approve langsung otomatis DITERBITKAN
        $this->actingAs($this->kades)
            ->get(route('kades.surat.index', ['tab' => 'menunggu']))
            ->assertOk()
            ->assertSee('Surat Keputusan Langsung Kades');

        $this->actingAs($this->kades)
            ->post(route('kades.surat.approve', $surat))
            ->assertRedirect(route('kades.surat.show', $surat))
            ->assertSessionHas('success');

        $surat->refresh();
        $this->assertSame(SuratStatus::DITERBITKAN, $surat->status);
        $this->assertNotNull($surat->nomor_surat);
        $this->assertNotNull($surat->file_pdf);
        Storage::disk('public')->assertExists($surat->file_pdf);

        // Karena langsung ke Kades tanpa RT, blok TTD RT tidak disisipkan di PDF
        $viewData = app(SuratService::class)->buildViewData($surat);
        $this->assertNull($viewData['ttdRtBase64']);
        $this->assertNull($viewData['namaRt']);

        $verifikasi = SuratVerifikasi::where('surat_id', $surat->id)->firstOrFail();
        $this->get(route('verifikasi.show', ['token' => $verifikasi->token]))
            ->assertOk()
            ->assertSee('SAH')
            ->assertSee($surat->nomor_surat);

        // Pengajuan via masyarakat.surat.store untuk alur KADES juga langsung ke MENUNGGU_KADES
        $this->actingAs($this->warga)
            ->post(route('masyarakat.surat.store', $jenisKades), [
                'rt_id' => $this->rt1->id,
                'pemohon' => [
                    'nama' => 'Warga Pemohon Uji',
                    'nik' => '3301010101017788',
                    'alamat' => 'Jl. Anggrek No. 12',
                ],
                'isian' => ['keperluan' => 'Keterangan Pindah'],
                'checklist' => [0 => '1'],
                'berkas' => [0 => UploadedFile::fake()->image('ktp2.jpg')],
            ])
            ->assertRedirect();

        $suratMasyarakat = Surat::latest('id')->firstOrFail();
        $this->assertSame(SuratStatus::MENUNGGU_KADES, $suratMasyarakat->status);

        // Jika Kades minta revisi (DRAFT) lalu warga submit ulang, tetap langsung ke MENUNGGU_KADES
        $this->actingAs($this->kades)
            ->post(route('kades.surat.reject', $suratMasyarakat), [
                'catatan_kades' => 'Mohon perjelas tujuan rekomendasi pada formulir.',
                'mode' => 'revisi',
            ])
            ->assertRedirect();

        $this->assertSame(SuratStatus::DRAFT, $suratMasyarakat->fresh()->status);

        $this->actingAs($this->warga)
            ->put(route('masyarakat.pengajuan.update', $suratMasyarakat), [
                'rt_id' => $this->rt1->id,
                'pemohon' => [
                    'nama' => 'Warga Pemohon Uji',
                    'nik' => '3301010101017788',
                    'alamat' => 'Jl. Anggrek No. 12',
                ],
                'isian' => ['keperluan' => 'Keterangan Pindah Domisili Antar Kecamatan'],
                'checklist' => [0 => '1'],
            ])
            ->assertRedirect();

        $this->assertSame(SuratStatus::MENUNGGU_KADES, $suratMasyarakat->fresh()->status);
    }
}
