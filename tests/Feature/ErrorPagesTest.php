<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasyarakatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_nonexistent_route_renders_custom_sigap_404_page(): void
    {
        $this->get('/halaman-tidak-ditemukan-sigap-xyz')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('images/logo/sigap.png')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('/peta-desa', false)
            ->assertSee('/informasi-desa', false)
            ->assertSee('/tanya-sigap', false);
    }

    public function test_unauthorized_role_access_renders_custom_sigap_403_page(): void
    {
        $this->seed(MasyarakatTestSeeder::class);
        $warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $this->actingAs($warga)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Anda Tidak Memiliki Izin Membuka Halaman Ini')
            ->assertSee('images/logo/sigap.png')
            ->assertDontSee('This action is unauthorized.');
    }

    public function test_all_standard_error_blade_templates_render_cleanly(): void
    {
        $codes = ['401', '402', '403', '404', '419', '429', '500', '503'];

        foreach ($codes as $code) {
            $html = view("errors.{$code}", [
                'exception' => new HttpException((int) $code, ''),
            ])->render();

            $this->assertStringContainsString($code, $html);
            $this->assertStringContainsString('images/logo/sigap.png', $html);
            $this->assertStringContainsString('Kembali ke Beranda', $html);
        }
    }
}
