<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\LaporanAiTriageService;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanAiClusterTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $kades;

    private User $warga1;

    private User $warga2;

    private User $warga3;

    private KategoriLaporan $katJalan;

    private KategoriLaporan $katLampu;

    private Wilayah $rt01;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);

        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
        $this->warga1 = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $this->warga2 = User::factory()->create(['name' => 'Warga Kedua', 'is_active' => true]);
        $this->warga2->assignRole(RoleName::MASYARAKAT->value);
        $this->warga3 = User::factory()->create(['name' => 'Warga Ketiga', 'is_active' => true]);
        $this->warga3->assignRole(RoleName::MASYARAKAT->value);

        $this->katJalan = KategoriLaporan::where('slug', 'jalan-rusak')->firstOrFail();
        $this->katLampu = KategoriLaporan::firstOrCreate(
            ['slug' => 'penerangan-jalan'],
            ['nama' => 'Penerangan Jalan', 'ikon' => 'lightbulb', 'aktif' => true],
        );
        $this->rt01 = Wilayah::where('kode', 'RT-01')->firstOrFail();
    }

    public function test_ai_triage_evaluates_photo_and_location_and_sets_urgency(): void
    {
        config()->set('sigap.ai_triage_enabled', true);
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.ai.openrouter_key', 'sk-or-v1-fake-triage-key');
        config()->set('services.ai.openrouter_model', 'openrouter/free');

        Http::fake([
            'https://openrouter.ai/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'valid' => true,
                            'urgensi' => 'darurat',
                            'skor_urgensi' => 96,
                            'ringkasan' => 'Foto memperlihatkan tiang listrik miring menimpa kabel di badan jalan utama.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($this->warga1)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Tiang Kabel Miring Hampir Roboh',
                'deskripsi' => 'Membahayakan kendaraan di jalan poros.',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.156000,
                'longitude' => 110.146000,
                'alamat_lokasi' => 'Jl. Poros RT 01',
                'foto' => [UploadedFile::fake()->image('tiang-darurat.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        $laporan = Laporan::where('judul', 'Tiang Kabel Miring Hampir Roboh')->firstOrFail();

        $this->assertTrue($laporan->ai_verified);
        $this->assertSame('darurat', $laporan->ai_urgensi);
        $this->assertSame(96, $laporan->ai_skor_urgensi);
        $this->assertSame('tinggi', $laporan->prioritas);
        $this->assertSame(1, $laporan->poin_laporan);
        $this->assertStringContainsString('tiang listrik miring', (string) $laporan->ai_ringkasan);
    }

    public function test_similar_reports_within_radius_merge_into_single_point_ticket_and_sync_resolution_for_all_reporters(): void
    {
        config()->set('sigap.ai_triage_enabled', true);
        config()->set('services.ai.openrouter_key', '');
        config()->set('services.ai.gemini_key', '');
        config()->set('services.ai.openai_key', '');
        config()->set('services.ai.groq_key', '');

        $initialCount = Laporan::count();

        // 1. Warga 1 membuat laporan di koordinat target
        $this->actingAs($this->warga1)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Aspal Bolong Depan Poskamling',
                'deskripsi' => 'Lubang cukup dalam membahayakan motor saat malam.',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.158000,
                'longitude' => 110.148000,
                'alamat_lokasi' => 'Depan Poskamling RT 01',
                'foto' => [UploadedFile::fake()->image('lubang-1.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        $this->assertSame($initialCount + 1, Laporan::count());
        $master = Laporan::where('judul', 'Aspal Bolong Depan Poskamling')->firstOrFail();
        $this->assertSame(1, $master->poin_laporan);

        // 2. Warga 2 melaporkan masalah sama dengan judul berbeda ~25 meter dari titik awal -> bergabung jadi 2 poin
        $this->actingAs($this->warga2)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Jalan Rusak Parah Dekat Gardu Warga',
                'deskripsi' => 'Permukaan aspal terkelupas dan berlubang.',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.158150,
                'longitude' => 110.148150,
                'alamat_lokasi' => 'Sebelah Gardu RT 01',
                'foto' => [UploadedFile::fake()->image('lubang-2.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        // 3. Warga 3 melaporkan masalah sama ~40 meter dari titik awal -> bergabung jadi 3 poin
        $this->actingAs($this->warga3)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Kerusakan Jalan Utama Jalur Pasar',
                'deskripsi' => 'Banyak pengendara hampir terjatuh karena lubang di aspal.',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.158250,
                'longitude' => 110.148200,
                'alamat_lokasi' => 'Jalur Pasar RT 01',
                'foto' => [UploadedFile::fake()->image('lubang-3.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        // 4. Warga 2 melaporkan masalah BERBEDA (Lampu Mati) di radius dekat (~20m) -> TETAP jadi laporan terpisah
        $this->actingAs($this->warga2)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Lampu Jalan Mati Total',
                'deskripsi' => 'Tiang penerangan gelap gulita sejak kemarin.',
                'kategori_id' => $this->katLampu->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.158100,
                'longitude' => 110.148100,
                'alamat_lokasi' => 'Pertigaan Poskamling',
                'foto' => [UploadedFile::fake()->image('lampu.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        // Hanya ada 2 laporan baru (1 cluster berpoin 3 + 1 laporan lampu terpisah)
        $this->assertSame($initialCount + 2, Laporan::count());

        $master->refresh();
        $this->assertSame(3, $master->poin_laporan);
        $this->assertCount(2, $master->pendukung);

        // Ketiga pelapor bisa melihat laporan yang sama dengan badge 3 Poin Pelapor
        foreach ([$this->warga1, $this->warga2, $this->warga3] as $reporter) {
            $this->actingAs($reporter)
                ->get(route('masyarakat.laporan-saya.index'))
                ->assertOk()
                ->assertSee($master->nomor_laporan)
                ->assertSee('3 Poin Pelapor');

            $this->actingAs($reporter)
                ->get(route('masyarakat.laporan-saya.show', $master))
                ->assertOk()
                ->assertSee('3 Poin Pelapor');
        }

        // Ketua RT melihat daftar & detail beserta 3 poin dan daftar pelapor serupa
        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $master))
            ->assertOk()
            ->assertSee('3 Poin Pelapor')
            ->assertSee('Warga Kedua')
            ->assertSee('Warga Ketiga');

        // RT memverifikasi (jalur mandiri) lalu menandai SELESAI satu kali
        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.verifikasi', $master), [
                'catatan_rt' => 'Sudah dicek di lapangan, segera kami perbaiki beramai-ramai.',
                'jalur_penanganan' => 'mandiri',
                'foto_verifikasi' => [UploadedFile::fake()->image('verif-rt.jpg')],
            ])
            ->assertRedirect(route('rt.laporan.show', $master));

        $this->actingAs($this->rt1)
            ->post(route('rt.laporan.selesai', $master), [
                'konfirmasi' => '1',
                'foto_sebelum' => UploadedFile::fake()->image('sebelum.jpg'),
                'foto_sesudah' => UploadedFile::fake()->image('sesudah.jpg'),
                'catatan_penyelesaian' => 'Lubang jalan sudah ditambal aspal dingin.',
            ])
            ->assertRedirect(route('rt.laporan.show', $master));

        // Kepala Desa memvalidasi penyelesaian satu kali
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.validasi', $master), [
                'konfirmasi' => '1',
                'catatan_validasi' => 'Divalidasi selesai oleh Kepala Desa.',
            ])
            ->assertRedirect(route('kades.laporan.show', $master));

        $master->refresh();
        $this->assertSame(LaporanStatus::DIVALIDASI_KADES, $master->status);

        // Ketiga pelapor menerima status akhir yang sama dan notifikasi masing-masing
        foreach ([$this->warga1, $this->warga2, $this->warga3] as $reporter) {
            $this->actingAs($reporter)
                ->get(route('masyarakat.laporan-saya.index'))
                ->assertOk()
                ->assertSee('Divalidasi Kepala Desa');

            $this->assertTrue(
                Notifikasi::where('user_id', $reporter->id)
                    ->where('judul', 'Laporan Telah Divalidasi Selesai')
                    ->exists()
            );
        }
    }

    public function test_short_and_long_judul_deskripsi_submit_without_character_limits(): void
    {
        config()->set('services.ai.openrouter_key', '');
        config()->set('services.ai.gemini_key', '');
        config()->set('services.ai.openai_key', '');
        config()->set('services.ai.groq_key', '');

        $this->actingAs($this->warga1)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Bolong',
                'deskripsi' => 'Parah',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.167000,
                'longitude' => 110.167000,
                'foto' => [UploadedFile::fake()->image('singkat.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'))
            ->assertSessionHasNoErrors();

        $shortLaporan = Laporan::where('judul', 'Bolong')->firstOrFail();
        $this->assertSame(LaporanStatus::BARU, $shortLaporan->status);
        $this->assertNull($shortLaporan->ai_analyzed_at);

        $longJudul = str_repeat('Jalan utama depan pos ronda sangat berlubang ', 8);
        $longDeskripsi = str_repeat('Kondisi aspal rusak parah tergenang air hujan dan licin. ', 120);

        $this->actingAs($this->warga2)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => trim($longJudul),
                'deskripsi' => trim($longDeskripsi),
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.169000,
                'longitude' => 110.169000,
                'foto' => [UploadedFile::fake()->image('panjang.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('laporan', [
            'user_id' => $this->warga2->id,
            'judul' => trim($longJudul),
        ]);
    }

    public function test_initial_submission_persists_without_blocking_and_artisan_command_completes_ai_triage(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.ai.openrouter_key', 'sk-or-v1-fake-async-key');
        config()->set('services.ai.openrouter_model', 'openrouter/free');

        Http::fake([
            'https://openrouter.ai/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'valid' => true,
                            'urgensi' => 'tinggi',
                            'skor_urgensi' => 88,
                            'ringkasan' => 'Foto memperlihatkan genangan tinggi menutup badan jalan.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $triageService = app(LaporanAiTriageService::class);
        $fotoPath = UploadedFile::fake()->image('banjir-async.jpg')->store('laporan', 'public');

        $pending = $triageService->createInitialSubmission($this->warga1, [
            'judul' => 'Banjir',
            'deskripsi' => 'Tinggi',
            'kategori_id' => $this->katJalan->id,
            'rt_id' => $this->rt01->id,
            'latitude' => -7.171000,
            'longitude' => 110.171000,
            'alamat_lokasi' => 'Gang Mawar',
        ], [$fotoPath]);

        // Tahap submit awal tidak menunggu AI HTTP call
        Http::assertNothingSent();
        $this->assertNull($pending->ai_analyzed_at);
        $this->assertNull($pending->ai_urgensi);

        // Worker background (via command) menuntaskan analisa AI setelah submit
        $this->artisan('sigap:triage-laporan', ['laporanId' => $pending->id])
            ->assertSuccessful();

        Http::assertSentCount(1);
        $pending->refresh();
        $this->assertTrue($pending->ai_verified);
        $this->assertSame('tinggi', $pending->ai_urgensi);
        $this->assertSame(88, $pending->ai_skor_urgensi);
        $this->assertNotNull($pending->ai_analyzed_at);
    }

    public function test_default_submission_disables_ai_and_notifies_rt_immediately(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.ai.openrouter_key', 'sk-or-v1-should-not-be-called');
        Http::fake();

        $this->assertFalse((bool) config('sigap.ai_triage_enabled'));

        $this->actingAs($this->warga1)
            ->post(route('masyarakat.laporan.store'), [
                'judul' => 'Saluran Tersumbat',
                'deskripsi' => 'Air meluap',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt01->id,
                'latitude' => -7.173000,
                'longitude' => 110.173000,
                'foto' => [UploadedFile::fake()->image('got-langsung.jpg')],
            ])
            ->assertRedirect(route('masyarakat.dashboard'))
            ->assertSessionHas('success');

        Http::assertNothingSent();

        $laporan = Laporan::where('judul', 'Saluran Tersumbat')->firstOrFail();
        $this->assertNull($laporan->ai_analyzed_at);
        $this->assertNull($laporan->ai_urgensi);
        $this->assertTrue(
            Notifikasi::where('user_id', $this->rt1->id)
                ->where('judul', 'Laporan Baru: Saluran Tersumbat')
                ->exists()
        );

        $this->actingAs($this->rt1)
            ->get(route('rt.laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee('Analisa AI Diproses');
    }
}
