<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Pengaturan;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WhatsAppPdfIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rt_approve_auto_publishes_and_sends_official_pdf_via_meta_whatsapp_api(): void
    {
        Storage::fake('public');
        config()->set('services.whatsapp.provider', 'meta');
        config()->set('services.whatsapp.base_url', 'https://graph.facebook.com/v18.0');
        config()->set('services.whatsapp.token', 'meta-test-token-123');
        config()->set('services.whatsapp.phone_number_id', '9988776655');
        config()->set('services.whatsapp.send_attachment', true);

        Http::fake([
            'https://graph.facebook.com/v18.0/9988776655/media' => Http::response(['id' => 'media-pdf-001'], 200),
            'https://graph.facebook.com/v18.0/9988776655/messages' => Http::response(['messages' => [['id' => 'wamid.123']]], 200),
        ]);

        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);

        $rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $surat = Surat::where('rt_id', $rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->firstOrFail();

        $this->actingAs($rt1)
            ->post(route('rt.surat.approve', $surat), [
                'catatan_rt' => 'Warga benar berdomisili di RT 01, pengantar disetujui.',
            ])
            ->assertRedirect(route('rt.surat.show', $surat))
            ->assertSessionHas('success');

        $surat->refresh();
        $this->assertSame(SuratStatus::DITERBITKAN, $surat->status);
        $this->assertNotNull($surat->nomor_surat);
        $this->assertNotNull($surat->file_pdf);
        Storage::disk('public')->assertExists($surat->file_pdf);

        Http::assertSent(function (HttpClientRequest $req): bool {
            return str_ends_with($req->url(), '/9988776655/media')
                && $req->hasHeader('Authorization', 'Bearer meta-test-token-123')
                && str_contains($req->body(), '%PDF-');
        });

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_ends_with($req->url(), '/9988776655/messages')
                && ($data['type'] ?? null) === 'document'
                && ($data['document']['id'] ?? null) === 'media-pdf-001'
                && str_starts_with((string) ($data['to'] ?? ''), '6281399900001');
        });
    }

    public function test_rt_approve_sends_pdf_via_fonnte_and_kades_terbitkan_sends_official_pdf(): void
    {
        Storage::fake('public');

        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);

        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        // Admin menyimpan pengaturan Fonnte terenkripsi lewat dashboard
        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'nama_desa' => 'Desa Contoh',
            'wa_enabled' => '1',
            'wa_provider' => 'fonnte',
            'wa_base_url' => 'https://api.fonnte.com/send',
            'wa_token' => 'fonnte-secret-xyz',
            'wa_send_on_rt_approve' => '1',
            'wa_send_on_kades_terbit' => '1',
            'wa_send_attachment' => '1',
        ])->assertRedirect(route('admin.pengaturan.edit'));

        $this->assertNotNull(Pengaturan::getValue('wa_token_enc'));
        $this->assertSame('fonnte-secret-xyz', Crypt::decryptString((string) Pengaturan::getValue('wa_token_enc')));

        $this->actingAs($admin)
            ->get(route('admin.pengaturan.edit'))
            ->assertOk()
            ->assertDontSee('fonnte-secret-xyz');

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success'], 200),
        ]);

        // Uji endpoint test-whatsapp
        $this->actingAs($admin)
            ->postJson(route('admin.pengaturan.test-whatsapp'), [
                'wa_test_phone' => '081234567890',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        // 1. RT Approve mengirim PDF pengantar via Fonnte
        $rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $suratRt = Surat::where('rt_id', $rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->firstOrFail();

        $this->actingAs($rt1)
            ->post(route('rt.surat.approve', $suratRt))
            ->assertSessionHas('success');

        // 2. Kades Terbitkan mengirim PDF resmi bertanda tangan QR via Fonnte
        $kades = User::where('email', 'kades@sigap.test')->firstOrFail();
        $this->actingAs($kades)->put(route('kades.profil.update'), [
            'name' => $kades->name,
            'email' => $kades->email,
            'ttd' => UploadedFile::fake()->image('ttd.png', 200, 100),
        ]);

        $suratDisetujui = Surat::where('status', SuratStatus::DISETUJUI_KADES->value)->firstOrFail();
        $this->actingAs($kades)
            ->post(route('kades.surat.terbitkan', $suratDisetujui))
            ->assertSessionHas('success');

        Http::assertSent(function (HttpClientRequest $req): bool {
            return $req->url() === 'https://api.fonnte.com/send'
                && $req->hasHeader('Authorization', 'fonnte-secret-xyz')
                && str_contains($req->body(), '%PDF-')
                && str_contains($req->body(), 'SIGAP')
                && str_contains($req->body(), 'Rincian ')
                && ! str_contains($req->body(), 'Pantau progres di:');
        });
    }

    public function test_link_only_mode_sends_formatted_whatsapp_message_with_direct_pdf_link(): void
    {
        Storage::fake('public');

        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);

        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'nama_desa' => 'Desa Contoh',
            'wa_enabled' => '1',
            'wa_provider' => 'fonnte',
            'wa_base_url' => 'https://api.fonnte.com/send',
            'wa_token' => 'fonnte-link-token',
            'wa_send_on_rt_approve' => '1',
            'wa_send_on_kades_terbit' => '1',
            'wa_send_attachment' => '0',
        ])->assertRedirect(route('admin.pengaturan.edit'));

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success'], 200),
        ]);

        $rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $suratRt = Surat::where('rt_id', $rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->firstOrFail();

        $this->actingAs($rt1)
            ->post(route('rt.surat.approve', $suratRt))
            ->assertSessionHas('success');

        $kades = User::where('email', 'kades@sigap.test')->firstOrFail();
        $this->actingAs($kades)->put(route('kades.profil.update'), [
            'name' => $kades->name,
            'email' => $kades->email,
            'ttd' => UploadedFile::fake()->image('ttd.png', 200, 100),
        ]);

        $suratDisetujui = Surat::where('status', SuratStatus::DISETUJUI_KADES->value)->firstOrFail();
        $this->actingAs($kades)
            ->post(route('kades.surat.terbitkan', $suratDisetujui))
            ->assertSessionHas('success');

        Http::assertSent(function (HttpClientRequest $req) use ($suratRt): bool {
            $data = $req->data();
            $msg = (string) ($data['message'] ?? '');

            return $req->url() === 'https://api.fonnte.com/send'
                && $req->hasHeader('Authorization', 'fonnte-link-token')
                && ! str_contains($req->body(), '%PDF-')
                && str_contains($msg, '*SIGAP — Surat Resmi Diterbitkan*')
                && str_contains($msg, '*Rincian Dokumen:*')
                && str_contains($msg, 'Unduh PDF Resmi')
                && str_contains($msg, route('surat.layanan.pdf', ['surat' => $suratRt, 'download' => 1]));
        });

        Http::assertSent(function (HttpClientRequest $req) use ($suratDisetujui): bool {
            $data = $req->data();
            $msg = (string) ($data['message'] ?? '');

            return $req->url() === 'https://api.fonnte.com/send'
                && $req->hasHeader('Authorization', 'fonnte-link-token')
                && ! str_contains($req->body(), '%PDF-')
                && str_contains($msg, '*SIGAP — Surat Resmi Diterbitkan*')
                && str_contains($msg, 'Unduh PDF Resmi')
                && str_contains($msg, route('surat.layanan.pdf', ['surat' => $suratDisetujui, 'download' => 1]));
        });
    }

    public function test_public_laporan_supports_search_filters_stats_and_preserves_privacy(): void
    {
        $this->seed(RtTestSeeder::class);

        $pelapor = User::where('email', 'warga.rt1@sigap.test')->firstOrFail();
        $rt1 = Wilayah::where('kode', 'RT-01')->firstOrFail();
        $rt2 = Wilayah::where('kode', 'RT-02')->firstOrFail();
        $kat = KategoriLaporan::firstOrFail();

        Laporan::create([
            'nomor_laporan' => 'LAP-FLT-001',
            'user_id' => $pelapor->id,
            'kategori_id' => $kat->id,
            'rt_id' => $rt1->id,
            'judul' => 'Perbaikan Talud Sungai Krajan',
            'deskripsi' => 'Talud mengalami retak ringan di pinggir saluran.',
            'latitude' => -7.1501,
            'longitude' => 110.1391,
            'alamat_lokasi' => 'Krajan RT 01',
            'poin_laporan' => 4,
            'ai_urgensi' => 'tinggi',
            'ai_skor_urgensi' => 88,
            'status' => LaporanStatus::DIVALIDASI_KADES->value,
        ]);

        Laporan::create([
            'nomor_laporan' => 'LAP-FLT-002',
            'user_id' => $pelapor->id,
            'kategori_id' => $kat->id,
            'rt_id' => $rt2->id,
            'judul' => 'Lampu Gang Mawar Padam',
            'deskripsi' => 'Butuh penggantian bohlam.',
            'latitude' => -7.1511,
            'longitude' => 110.1411,
            'alamat_lokasi' => 'Gang Mawar RT 02',
            'status' => LaporanStatus::BARU->value,
        ]);

        $response = $this->get(route('publik.laporan', ['q' => 'Talud', 'status' => 'selesai', 'rt' => $rt1->id]));
        $response->assertOk()
            ->assertSee('Perbaikan Talud Sungai Krajan')
            ->assertSee('4 Pelapor Sekitar')
            ->assertDontSee('Lampu Gang Mawar Padam')
            ->assertDontSee('warga.rt1@sigap.test');
    }
}
