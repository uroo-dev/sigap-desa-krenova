<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\FcmToken;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_firebase_config_js_endpoint_serves_valid_javascript(): void
    {
        config([
            'services.firebase.project_id' => 'sigap-demo-project',
            'services.firebase.api_key' => 'demo-api-key',
        ]);

        $response = $this->get(route('firebase.config-js'));

        $response->assertOk();
        $this->assertStringContainsString('application/javascript', (string) $response->headers->get('Content-Type'));
        $response->assertSee('self.firebaseConfig =', false);
        $response->assertSee('sigap-demo-project', false);
    }

    public function test_fcm_token_endpoint_supports_multiple_devices_token_refresh_and_all_roles(): void
    {
        $this->seed(RoleSeeder::class);

        $warga = User::factory()->create(['is_active' => true]);
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $rt = User::factory()->create(['is_active' => true]);
        $rt->assignRole(RoleName::KETUA_RT->value);

        $longUa = str_repeat('Mozilla/5.0 Chrome/130 Mobile ', 12);

        // Device 1 (HP Android)
        $this->actingAs($warga)
            ->postJson(route('fcm-token.store'), [
                'token' => 'token-android-001',
                'platform' => 'android',
                'device_name' => $longUa,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Refresh / re-register same token (must NOT fail unique validation)
        $this->actingAs($warga)
            ->postJson(route('fcm-token.store'), [
                'token' => 'token-android-001',
                'platform' => 'android',
                'device_name' => 'Pixel 8',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Device 2 (Laptop Web) must NOT deactivate Device 1
        $this->actingAs($warga)
            ->postJson(route('fcm-token.store'), [
                'token' => 'token-web-002',
                'platform' => 'web',
                'device_name' => 'Chrome Desktop',
            ])
            ->assertOk();

        $this->assertSame(2, FcmToken::forUser($warga->id)->count());

        // RT role also allowed on shared /fcm-token endpoint
        $this->actingAs($rt)
            ->postJson(route('fcm-token.store'), [
                'token' => 'token-rt-001',
                'platform' => 'web',
            ])
            ->assertOk();

        $this->assertSame(1, FcmToken::forUser($rt->id)->count());
    }

    public function test_creating_notifikasi_automatically_dispatches_fcm_webpush_and_deactivates_invalid_tokens(): void
    {
        $this->seed(RoleSeeder::class);

        $warga = User::factory()->create(['is_active' => true]);
        $warga->assignRole(RoleName::MASYARAKAT->value);

        FcmToken::create([
            'user_id' => $warga->id,
            'token' => 'valid-token-123',
            'platform' => 'android',
            'is_active' => true,
        ]);

        FcmToken::create([
            'user_id' => $warga->id,
            'token' => 'expired-token-404',
            'platform' => 'web',
            'is_active' => true,
        ]);

        config([
            'services.firebase.enabled' => true,
            'services.firebase.project_id' => 'sigap-test-proj',
            'services.firebase.client_email' => 'firebase@sigap-test-proj.iam.gserviceaccount.com',
            'services.firebase.private_key' => 'unused-because-access-token-set',
            'services.firebase.access_token' => 'mock-oauth-access-token',
        ]);

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/sigap-test-proj/messages:send' => function ($request) {
                $payload = $request->data();
                $token = $payload['message']['token'] ?? '';

                if ($token === 'expired-token-404') {
                    return Http::response(['error' => ['status' => 'NOT_FOUND', 'message' => 'UNREGISTERED']], 404);
                }

                return Http::response(['name' => 'projects/sigap-test-proj/messages/msg-1'], 200);
            },
        ]);

        Notifikasi::create([
            'user_id' => $warga->id,
            'judul' => 'Laporan Selesai',
            'pesan' => 'Lampu jalan sudah diperbaiki oleh petugas.',
            'tipe' => 'success',
            'url' => '/masyarakat/laporan-saya/1',
        ]);

        Http::assertSentCount(2);
        Http::assertSent(function ($request): bool {
            $msg = $request->data()['message'] ?? [];

            return ($msg['webpush']['headers']['Urgency'] ?? null) === 'high'
                && ($msg['webpush']['fcm_options']['link'] ?? null) === '/masyarakat/laporan-saya/1'
                && array_key_exists('image', $msg['notification'] ?? []) === false;
        });

        $this->assertTrue((bool) FcmToken::where('token', 'valid-token-123')->value('is_active'));
        $this->assertFalse((bool) FcmToken::where('token', 'expired-token-404')->value('is_active'));
    }

    public function test_authenticated_user_can_trigger_fcm_test_notification_and_see_test_button(): void
    {
        $this->seed(RoleSeeder::class);

        $warga = User::factory()->create(['is_active' => true]);
        $warga->assignRole(RoleName::MASYARAKAT->value);

        config([
            'services.firebase.enabled' => true,
            'services.firebase.project_id' => 'sigap-test-proj',
            'services.firebase.client_email' => 'firebase@sigap-test-proj.iam.gserviceaccount.com',
            'services.firebase.private_key' => 'unused-because-access-token-set',
            'services.firebase.access_token' => 'mock-oauth-access-token',
        ]);

        // Belum punya token -> 422 dengan pesan jelas
        $this->actingAs($warga)
            ->postJson(route('fcm-token.test'))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        FcmToken::create([
            'user_id' => $warga->id,
            'token' => 'test-device-token',
            'platform' => 'android',
            'is_active' => true,
        ]);

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/sigap-test-proj/messages:send' => Http::response([
                'name' => 'projects/sigap-test-proj/messages/test-1',
            ], 200),
        ]);

        $this->actingAs($warga)
            ->postJson(route('fcm-token.test'))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($warga)
            ->get(route('masyarakat.notifikasi.index'))
            ->assertOk()
            ->assertSee('Uji Coba Push Notifikasi HP')
            ->assertSee('Uji Sekarang');
    }
}
