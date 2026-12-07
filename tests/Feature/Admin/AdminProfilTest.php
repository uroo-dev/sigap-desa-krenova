<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfilTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create([
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $this->admin->assignRole(RoleName::ADMIN->value);
    }

    public function test_admin_can_view_update_profile_avatar_and_password(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil.edit'))
            ->assertOk()
            ->assertSee($this->admin->name)
            ->assertSee('Administrator')
            ->assertSee('Keamanan');

        $this->actingAs($this->admin)
            ->put(route('admin.profil.update'), [
                'name' => 'Admin Desa Utama',
                'email' => $this->admin->email,
                'no_hp' => '081234567899',
            ])
            ->assertRedirect(route('admin.profil.edit'));

        $this->assertSame('Admin Desa Utama', $this->admin->fresh()->name);

        $avatar = UploadedFile::fake()->image('avatar-admin.png', 200, 200);
        $this->actingAs($this->admin)
            ->post(route('admin.profil.avatar'), ['avatar' => $avatar])
            ->assertRedirect();

        Storage::disk('public')->assertExists($this->admin->fresh()->avatar);

        $this->actingAs($this->admin)
            ->put(route('admin.profil.password'), [
                'current_password' => 'password123',
                'password' => 'AdminBaru2026!',
                'password_confirmation' => 'AdminBaru2026!',
            ])
            ->assertRedirect(route('admin.profil.edit'));

        $this->assertTrue(Hash::check('AdminBaru2026!', $this->admin->fresh()->password));
    }
}
