<?php

namespace Tests\Feature\Rt;

use App\Models\User;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RtProfilTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
    }

    public function test_rt_can_update_profile_ttd_and_password(): void
    {
        $this->actingAs($this->rt1)
            ->get(route('rt.profil.edit'))
            ->assertOk()
            ->assertSee($this->rt1->name);

        $ttdFile = UploadedFile::fake()->image('ttd-rt1.png', 300, 150);

        $this->actingAs($this->rt1)
            ->put(route('rt.profil.update'), [
                'name' => 'Hendra Wijaya (Ketua RT 01)',
                'email' => 'rt1@sigap.test',
                'no_hp' => '081299988877',
                'ttd' => $ttdFile,
            ])
            ->assertRedirect(route('rt.profil.edit'));

        $fresh = $this->rt1->fresh();
        $this->assertSame('Hendra Wijaya (Ketua RT 01)', $fresh->name);
        $this->assertNotNull($fresh->ttd_path);
        Storage::disk('public')->assertExists($fresh->ttd_path);

        $this->actingAs($this->rt1)
            ->put(route('rt.profil.password'), [
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('rt.profil.edit'));

        $this->assertTrue(Hash::check('passwordbaru123', $this->rt1->fresh()->password));
    }

    public function test_rt_profil_rejects_mismatched_password_and_invalid_ttd_file(): void
    {
        $this->actingAs($this->rt1)
            ->put(route('rt.profil.password'), [
                'password' => 'passwordbaru123',
                'password_confirmation' => 'tidak-cocok',
            ])
            ->assertSessionHasErrors('password');

        $invalidTtd = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->actingAs($this->rt1)
            ->put(route('rt.profil.update'), [
                'name' => $this->rt1->name,
                'email' => $this->rt1->email,
                'ttd' => $invalidTtd,
            ])
            ->assertSessionHasErrors('ttd');
    }

    public function test_rt_can_remove_uploaded_ttd_from_profile(): void
    {
        $ttdFile = UploadedFile::fake()->image('ttd-rt-hapus.png', 200, 100);

        $this->actingAs($this->rt1)
            ->put(route('rt.profil.update'), [
                'name' => $this->rt1->name,
                'email' => $this->rt1->email,
                'ttd' => $ttdFile,
            ])
            ->assertRedirect(route('rt.profil.edit'));

        $path = $this->rt1->fresh()->ttd_path;
        $this->assertNotNull($path);

        $this->actingAs($this->rt1)
            ->put(route('rt.profil.update'), [
                'name' => $this->rt1->name,
                'email' => $this->rt1->email,
                'hapus_ttd' => '1',
            ])
            ->assertRedirect(route('rt.profil.edit'));

        $this->assertNull($this->rt1->fresh()->ttd_path);
        Storage::disk('public')->assertMissing($path);

        $avatar = UploadedFile::fake()->image('avatar-rt.png', 200, 200);
        $this->actingAs($this->rt1)
            ->post(route('rt.profil.avatar'), ['avatar' => $avatar])
            ->assertRedirect();

        $this->assertNotNull($this->rt1->fresh()->avatar);
        Storage::disk('public')->assertExists($this->rt1->fresh()->avatar);
    }
}
