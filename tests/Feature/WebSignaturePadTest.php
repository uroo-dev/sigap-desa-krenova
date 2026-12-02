<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Livewire\Admin\UserTable;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\SuratService;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WebSignaturePadTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PNG_DATA_URI = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([RoleSeeder::class, JenisSuratSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_kades_and_rt_profil_render_web_signature_pad_instead_of_file_upload_and_save_canvas_png(): void
    {
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);

        $kades = User::factory()->create(['is_active' => true]);
        $kades->assignRole(RoleName::KEPALA_DESA->value);

        $ketuaRt = User::factory()->create(['is_active' => true, 'rt_id' => $rt->id]);
        $ketuaRt->assignRole(RoleName::KETUA_RT->value);

        // Pastikan view Kades & RT menampilkan kanvas TTD langsung di web, bukan input file foto
        $this->actingAs($kades)
            ->get(route('kades.profil.edit'))
            ->assertOk()
            ->assertSee('data-sigap-signature-pad')
            ->assertSee('data-pad-canvas')
            ->assertDontSee('type="file" name="ttd"', false);

        $this->actingAs($ketuaRt)
            ->get(route('rt.profil.edit'))
            ->assertOk()
            ->assertSee('data-sigap-signature-pad')
            ->assertSee('data-pad-canvas')
            ->assertDontSee('type="file" name="ttd"', false);

        // Simpan TTD Kades dari kanvas web base64 PNG
        $this->actingAs($kades)
            ->put(route('kades.profil.update'), [
                'name' => $kades->name,
                'email' => $kades->email,
                'ttd_data' => self::VALID_PNG_DATA_URI,
            ])
            ->assertRedirect(route('kades.profil.edit'));

        $kadesPath = $kades->fresh()->ttd_path;
        $this->assertNotNull($kadesPath);
        Storage::disk('public')->assertExists($kadesPath);

        // Simpan TTD RT dari kanvas web base64 PNG
        $this->actingAs($ketuaRt)
            ->put(route('rt.profil.update'), [
                'name' => $ketuaRt->name,
                'email' => $ketuaRt->email,
                'ttd_data' => self::VALID_PNG_DATA_URI,
            ])
            ->assertRedirect(route('rt.profil.edit'));

        $rtPath = $ketuaRt->fresh()->ttd_path;
        $this->assertNotNull($rtPath);
        Storage::disk('public')->assertExists($rtPath);

        // Verifikasi SuratService memuat TTD Kades & TTD RT ke view data PDF saat DITERBITKAN
        $jenis = JenisSurat::firstOrFail();
        $pemohon = User::factory()->create(['is_active' => true, 'rt_id' => $rt->id]);
        $pemohon->assignRole(RoleName::MASYARAKAT->value);

        $surat = Surat::create([
            'user_id' => $pemohon->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $rt->id,
            'status' => SuratStatus::DITERBITKAN,
            'tanggal_pengajuan' => now(),
            'tanggal_terbit' => now(),
            'nomor_surat' => '470/0001/DS/2026',
            'data_isian' => ['_pemohon' => ['nama' => 'Budi Santoso']],
        ]);

        $viewData = app(SuratService::class)->buildViewData($surat);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $viewData['ttdBase64']);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $viewData['ttdRtBase64']);
        $this->assertSame($ketuaRt->name, $viewData['namaRt']);
    }

    public function test_pemohon_can_draw_signature_on_surat_form_preview_live_and_save_to_pdf(): void
    {
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 02', 'kode' => 'RT-02']);
        $jenis = JenisSurat::firstOrFail();

        $wargaUser = User::factory()->create(['is_active' => true, 'rt_id' => $rt->id]);
        $wargaUser->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($wargaUser)
            ->get(route('surat.layanan.create', $jenis))
            ->assertOk()
            ->assertSee('data-sigap-signature-pad')
            ->assertSee('pemohon[ttd_pemohon_data]');

        // Pratinjau PDF live langsung merender tanda tangan yang bersangkutan dari kanvas web
        $this->actingAs($wargaUser)
            ->post(route('surat.layanan.preview-live'), [
                'jenis_surat_id' => $jenis->id,
                'rt_id' => $rt->id,
                'pemohon' => [
                    'nama' => 'Siti Aminah',
                    'ttd_pemohon_data' => self::VALID_PNG_DATA_URI,
                ],
                'isian' => ['keperluan' => 'Persyaratan KPR'],
            ])
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Submit form surat menyimpan PNG kanvas ke disk public (bukan raw base64 di DB)
        $isianPayload = [];
        foreach ($jenis->effectiveFormFields() as $field) {
            $isianPayload[$field['key']] = ($field['type'] ?? 'text') === 'date'
                ? now()->toDateString()
                : (($field['type'] ?? 'text') === 'number' ? '100' : 'Keperluan resmi administrasi');
        }

        $this->actingAs($wargaUser)
            ->post(route('surat.layanan.store', $jenis), [
                'rt_id' => $rt->id,
                'pemohon' => [
                    'nama' => 'Siti Aminah',
                    'ttd_pemohon_data' => self::VALID_PNG_DATA_URI,
                ],
                'isian' => $isianPayload,
            ])
            ->assertRedirect();

        $surat = Surat::where('user_id', $wargaUser->id)->latest()->firstOrFail();
        $storedPath = $surat->data_isian['_pemohon']['ttd_pemohon_path'] ?? null;

        $this->assertNotNull($storedPath);
        $this->assertArrayNotHasKey('ttd_pemohon_data', $surat->data_isian['_pemohon']);
        Storage::disk('public')->assertExists($storedPath);

        $viewData = app(SuratService::class)->buildViewData($surat);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $viewData['ttdPemohonBase64']);
    }

    public function test_admin_can_save_web_signature_via_user_table_and_controller_and_rejects_invalid_data(): void
    {
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 03', 'kode' => 'RT-03']);

        Livewire::actingAs($this->admin)
            ->test(UserTable::class)
            ->call('openCreateModal')
            ->set('name', 'Ketua RT Kanvas')
            ->set('email', 'rt.kanvas@sigap.test')
            ->set('role', RoleName::KETUA_RT->value)
            ->set('rt_id', (string) $rt->id)
            ->set('password', 'password123')
            ->set('ttdData', self::VALID_PNG_DATA_URI)
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $rtUser = User::where('email', 'rt.kanvas@sigap.test')->firstOrFail();
        $this->assertNotNull($rtUser->ttd_path);
        Storage::disk('public')->assertExists($rtUser->ttd_path);

        // Negative path: base64 palsu / bukan PNG valid ditolak
        $this->actingAs($rtUser)
            ->put(route('rt.profil.update'), [
                'name' => $rtUser->name,
                'email' => $rtUser->email,
                'ttd_data' => 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=',
            ])
            ->assertSessionHasErrors('ttd_data');
    }
}
