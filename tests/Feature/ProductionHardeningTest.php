<?php

namespace Tests\Feature;

use App\Models\AparaturDesa;
use App\Models\Berita;
use App\Models\FasilitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\LaporanPendukung;
use App\Models\LaporanProgress;
use App\Models\MutasiWarga;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\PengumumanDesa;
use App\Models\PotensiDesa;
use App\Models\Surat;
use App\Models\SuratVerifikasi;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Services\WhatsAppService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limiting_blocks_after_five_attempts(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => 'salah@sigap.test',
                'password' => 'salah123',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'salah@sigap.test',
            'password' => 'salah123',
        ])->assertStatus(429);
    }

    public function test_password_reset_routes_work_for_registered_user(): void
    {
        $user = User::factory()->create(['email' => 'warga.reset@sigap.test']);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => 'warga.reset@sigap.test'])
            ->assertSessionHas('success');

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect(route('login'))->assertSessionHas('success');
    }

    public function test_google_id_is_unique_at_database_level(): void
    {
        User::factory()->create(['google_id' => 'unique-google-123']);

        $this->expectException(QueryException::class);
        User::factory()->create(['google_id' => 'unique-google-123']);
    }

    public function test_database_seeder_populates_complete_krenova_master_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Pengaturan::count());
        $this->assertGreaterThan(0, Wilayah::rt()->count());
        $this->assertGreaterThan(0, KategoriLaporan::count());
        $this->assertGreaterThan(0, JenisSurat::count());
        $this->assertGreaterThan(0, Berita::count());
        $this->assertSame(5, FasilitasDesa::count());
    }

    public function test_dummy_data_seeder_populates_at_least_ten_records_per_domain_idempotently(): void
    {
        Storage::fake('public');

        $this->seed(DummyDataSeeder::class);
        $this->seed(DummyDataSeeder::class);

        $this->assertGreaterThanOrEqual(10, Wilayah::rt()->count());
        $this->assertGreaterThanOrEqual(10, AparaturDesa::count());
        $this->assertGreaterThanOrEqual(10, User::count());
        $this->assertGreaterThanOrEqual(10, Keluarga::count());
        $this->assertGreaterThanOrEqual(10, Warga::count());
        $this->assertGreaterThanOrEqual(10, KategoriLaporan::count());
        $this->assertGreaterThanOrEqual(10, JenisSurat::count());
        $this->assertGreaterThanOrEqual(10, FasilitasDesa::count());
        $this->assertGreaterThanOrEqual(10, PotensiDesa::count());
        $this->assertGreaterThanOrEqual(10, Berita::count());
        $this->assertGreaterThanOrEqual(10, PengumumanDesa::count());
        $this->assertGreaterThanOrEqual(10, Laporan::count());
        $this->assertGreaterThanOrEqual(10, LaporanProgress::count());
        $this->assertGreaterThanOrEqual(10, LaporanPendukung::count());
        $this->assertGreaterThanOrEqual(10, Surat::count());
        $this->assertGreaterThanOrEqual(10, SuratVerifikasi::count());
        $this->assertGreaterThanOrEqual(10, MutasiWarga::count());
        $this->assertGreaterThanOrEqual(10, Notifikasi::count());
    }

    public function test_security_headers_and_nullable_whatsapp_service_are_production_safe(): void
    {
        config()->set('services.whatsapp.token', null);
        config()->set('services.whatsapp.phone_number_id', null);

        $wa = app(WhatsAppService::class);
        $this->assertFalse($wa->isConfigured());

        $response = $this->get(route('home'))->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_production_indexes_and_home_query_budget_prevent_n_plus_one(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Schema::hasIndex('laporan', 'laporan_status_created_idx'));
        $this->assertTrue(Schema::hasIndex('surat', 'surat_status_created_idx'));
        $this->assertTrue(Schema::hasIndex('warga', 'warga_rt_status_idx'));
        $this->assertTrue(Schema::hasIndex('wilayah', 'wilayah_tipe_nama_idx'));

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('home'))->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(25, $queryCount, "Terlalu banyak query SQL di halaman beranda ({$queryCount}).");
    }
}
