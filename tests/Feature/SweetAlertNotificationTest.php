<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SweetAlertNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_flash_success_and_error_render_into_sweetalert_payload_across_layouts(): void
    {
        $publicResponse = $this->withSession([
            'success' => 'Laporan berhasil disimpan.',
            'error' => "Terjadi kendala pada berkas 'lampiran'.",
        ])->get(route('home'));

        $publicResponse->assertOk()
            ->assertSee('id="sigap-flash-alerts"', false)
            ->assertSee('Laporan berhasil disimpan.')
            ->assertDontSee('Tutup pemberitahuan');

        $guestResponse = $this->withSession([
            'error' => 'Kredensial login tidak valid.',
        ])->get(route('login'));

        $guestResponse->assertOk()
            ->assertSee('id="sigap-flash-alerts"', false)
            ->assertSee('Kredensial login tidak valid.');
    }

    public function test_validation_errors_render_into_sweetalert_error_payload(): void
    {
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag(['email' => ['Format email tidak valid.']]));

        view()->share('errors', $errors);
        $html = $this->blade('<x-toast />');

        $this->assertStringContainsString('id="sigap-flash-alerts"', $html);
        $this->assertStringContainsString('Format email tidak valid.', $html);
    }
}
