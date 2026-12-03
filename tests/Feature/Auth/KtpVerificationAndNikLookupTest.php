<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

        // x-select merender input pencarian
        $this->actingAs($this->admin)
            ->get(route('admin.aparatur.create'))
            ->assertOk()
            ->assertSee('Ketik untuk mencari...')
            ->assertSee('NIK 16 Digit');

        // Endpoint lookup NIK untuk warga yang sudah terdaftar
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

        // Endpoint lookup NIK untuk warga baru tetap mendekode JK & tanggal lahir SIAK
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

    public function test_register_requires_ktp_and_rejects_non_villager_or_duplicate_ktp(): void
    {
        Storage::fake('local');

        // 1. Warga luar desa (tidak terdaftar di tabel warga) harus ditolak dengan peringatan hubungi Admin Desa
        $this->post('/register', [
            'foto_ktp' => UploadedFile::fake()->image('ktp-luar.jpg', 600, 380),
            'nik' => '3301010101909999',
            'name' => 'Orang Luar',
            'email' => 'luar@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('nik');

        $this->assertDatabaseMissing('users', ['email' => 'luar@example.com']);

        // 2. Daftarkan warga desa resmi
        $warga = Warga::create([
            'rt_id' => $this->rt->id,
            'nik' => '3301010101880005',
            'nama_lengkap' => 'Agus Salim',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1988-01-01',
            'status_kependudukan' => 'aktif',
        ]);

        $this->post('/register', [
            'foto_ktp' => UploadedFile::fake()->image('ktp-agus.jpg', 600, 380),
            'nik' => '3301010101880005',
            'name' => 'Agus Salim',
            'email' => 'agus@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'agus@example.com')->firstOrFail();
        $this->assertSame($user->id, $warga->fresh()->user_id);
        Storage::disk('local')->assertExists($warga->fresh()->foto_ktp);

        $this->post('/logout');

        // 3. Akun kedua menggunakan NIK/KTP yang sama harus ditolak (1 akun = 1 KTP)
        $this->post('/register', [
            'foto_ktp' => UploadedFile::fake()->image('ktp-duplikat.jpg', 600, 380),
            'nik' => '3301010101880005',
            'name' => 'Akun Kedua',
            'email' => 'kedua@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('nik');

        $this->assertDatabaseMissing('users', ['email' => 'kedua@example.com']);
    }

    public function test_masyarakat_must_login_with_google_and_new_google_user_verifies_ktp(): void
    {
        Storage::fake('local');
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        $wargaUser = User::factory()->create([
            'email' => 'warga.google@gmail.com',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);
        $wargaUser->assignRole(RoleName::MASYARAKAT->value);

        // Login password biasa untuk warga ditolak -> wajib Google asli
        $this->post('/login', [
            'email' => 'warga.google@gmail.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Login via Google asli berhasil untuk akun terdaftar
        $existingSocialite = (new SocialiteUser)->map([
            'id' => 'google-existing-1',
            'name' => 'Warga Google',
            'email' => 'warga.google@gmail.com',
            'avatar' => 'https://example.com/a.jpg',
        ]);
        Socialite::fake('google', $existingSocialite);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($wargaUser);

        $this->post('/logout');

        // Google user baru diarahkan ke /register lalu menyelesaikan verifikasi KTP tanpa password
        $wargaDesa = Warga::create([
            'rt_id' => $this->rt->id,
            'nik' => '3301015007940004',
            'nama_lengkap' => 'Rina Melati',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1994-07-10',
            'status_kependudukan' => 'aktif',
        ]);

        $newSocialite = (new SocialiteUser)->map([
            'id' => 'google-rina-99',
            'name' => 'Rina Melati',
            'email' => 'rina.melati@gmail.com',
            'avatar' => 'https://example.com/rina.jpg',
        ]);
        Socialite::fake('google', $newSocialite);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('register'))
            ->assertSessionHas('pending_google_registration');

        $this->post('/register', [
            'foto_ktp' => UploadedFile::fake()->image('ktp-rina.jpg', 600, 380),
            'nik' => '3301015007940004',
            'name' => 'Rina Melati',
            'email' => 'rina.melati@gmail.com',
        ])->assertRedirect(route('dashboard'));

        $rinaUser = User::where('google_id', 'google-rina-99')->firstOrFail();
        $this->assertAuthenticatedAs($rinaUser);
        $this->assertSame($rinaUser->id, $wargaDesa->fresh()->user_id);
        $this->assertSame($this->rt->id, $rinaUser->rt_id);
    }
}
