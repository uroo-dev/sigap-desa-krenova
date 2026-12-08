<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class KtpVerificationAndNikLookupTest extends TestCase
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

    public function test_searchable_select_and_nik_lookup_autofill_work_in_admin_forms(): void
    {
        Warga::create([
            'rt_id' => $this->rt->id,
            'nik' => '3301014506950003',
            'nama_lengkap' => 'Dewi Sartika',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1995-06-05',
            'tempat_lahir' => 'Cilacap',
            'agama' => 'Islam',
            'pekerjaan' => 'Pedagang',
            'no_hp' => '081311112222',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.aparatur.create'))
            ->assertOk()
            ->assertSee('Ketik untuk mencari...')
            ->assertSee('NIK 16 Digit');

        $this->actingAs($this->admin)
            ->getJson(route('admin.masyarakat.warga.lookup-nik', ['nik' => '3301014506950003']))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'nama_lengkap' => 'Dewi Sartika',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '1995-06-05',
                'pekerjaan' => 'Pedagang',
            ]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.masyarakat.warga.lookup-nik', ['nik' => '3301011203900008']))
            ->assertOk()
            ->assertJson([
                'found' => false,
                'siak_valid' => true,
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1990-03-12',
            ]);
    }

    public function test_register_requires_villager_nik_and_enforces_one_account_per_nik(): void
    {
        // 1. Warga luar desa (tidak terdaftar di tabel warga) ditolak dengan peringatan hubungi Admin Desa
        $this->post('/register', [
            'nik' => '3301010101909999',
            'name' => 'Orang Luar',
            'email' => 'luar@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('nik');

        $this->assertDatabaseMissing('users', ['email' => 'luar@example.com']);

        // 2. Daftarkan warga desa resmi hanya dengan nomor KTP (tanpa wajib upload foto KTP)
        $warga = Warga::create([
            'rt_id' => $this->rt->id,
            'nik' => '3301010101880005',
            'nama_lengkap' => 'Agus Salim',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1988-01-01',
            'status_kependudukan' => 'aktif',
        ]);

        $this->post('/register', [
            'nik' => '3301010101880005',
            'name' => 'Agus Salim',
            'email' => 'agus@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('masyarakat.dashboard'));

        $user = User::where('email', 'agus@example.com')->firstOrFail();
        $this->assertSame($user->id, $warga->fresh()->user_id);

        $this->post('/logout');

        // 3. Akun kedua menggunakan NIK yang sama harus ditolak (1 akun = 1 NIK)
        $this->post('/register', [
            'nik' => '3301010101880005',
            'name' => 'Akun Kedua',
            'email' => 'kedua@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('nik');

        $this->assertDatabaseMissing('users', ['email' => 'kedua@example.com']);
    }

    public function test_masyarakat_seeded_user_can_login_with_password_or_google(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        $seededWarga = User::factory()->create([
            'email' => 'warga.seeder@sigap.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $seededWarga->assignRole(RoleName::MASYARAKAT->value);

        // Login email & password tetap berjalan untuk akun masyarakat seeder
        $this->post('/login', [
            'email' => 'warga.seeder@sigap.test',
            'password' => 'password',
        ])->assertRedirect(route('masyarakat.dashboard'));
        $this->assertAuthenticatedAs($seededWarga);

        $this->post('/logout');

        // Login Google juga berjalan langsung
        $socialiteUser = (new SocialiteUser)->map([
            'id' => 'google-warga-1',
            'name' => 'Warga Google',
            'email' => 'warga.seeder@sigap.test',
            'avatar' => 'https://example.com/a.jpg',
        ]);
        Socialite::fake('google', $socialiteUser);

        $this->get(route('auth.google.callback'))->assertRedirect(route('masyarakat.dashboard'));
        $this->assertAuthenticatedAs($seededWarga);
    }
}
