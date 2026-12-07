<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Models\FcmToken;
use App\Services\FirebaseCloudMessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class FcmTokenController extends Controller
{
    /**
     * Sajikan konfigurasi Firebase public untuk Service Worker (/firebase-messaging-sw.js).
     */
    public function configJs(): Response
    {
        $config = [
            'apiKey' => config('services.firebase.api_key'),
            'authDomain' => config('services.firebase.auth_domain'),
            'projectId' => config('services.firebase.project_id'),
            'storageBucket' => config('services.firebase.storage_bucket'),
            'messagingSenderId' => config('services.firebase.messaging_sender_id'),
            'appId' => config('services.firebase.app_id'),
            'measurementId' => config('services.firebase.measurement_id'),
        ];

        return response(
            'self.firebaseConfig = '.json_encode($config, JSON_UNESCAPED_SLASHES).';',
            200,
            [
                'Content-Type' => 'application/javascript; charset=UTF-8',
                'Cache-Control' => 'no-store, private',
            ]
        );
    }

    /**
     * Simpan atau perbarui FCM token milik user yang login (mendukung multi-device).
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'string', 'in:web,android,ios'],
            'device_name' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = Auth::user();
        $deviceName = $request->filled('device_name')
            ? Str::limit((string) $request->device_name, 250, '')
            : null;

        FcmToken::updateOrCreate(
            ['token' => (string) $request->token],
            [
                'user_id' => $user->id,
                'platform' => $request->platform ?? 'web',
                'device_name' => $deviceName,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'FCM token tersimpan',
        ]);
    }

    /**
     * Nonaktifkan FCM token (saat logout atau izin dicabut).
     */
    public function destroy(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        FcmToken::where('token', $request->token)
            ->where('user_id', Auth::id())
            ->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'FCM token dinonaktifkan',
        ]);
    }

    /**
     * Daftar token aktif milik user (untuk debugging/admin).
     */
    public function index(): JsonResponse
    {
        $tokens = FcmToken::forUser(Auth::id())
            ->orderByDesc('last_used_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tokens,
        ]);
    }

    /**
     * Kirim push notification uji coba ke semua perangkat aktif user yang sedang login.
     */
    public function sendTest(Request $request, FirebaseCloudMessagingService $fcmService): JsonResponse
    {
        if (! $fcmService->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi Firebase belum aktif atau belum lengkap di server.',
            ], 422);
        }

        $user = Auth::user();
        $activeCount = FcmToken::forUser($user->id)->count();

        if ($activeCount === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat ini belum terdaftar. Izinkan notifikasi browser terlebih dahulu lalu coba lagi.',
            ], 422);
        }

        $targetUrl = match (true) {
            $user->hasRole('masyarakat') => route('masyarakat.notifikasi.index'),
            default => url('/dashboard'),
        };

        $result = $fcmService->sendToUser(
            $user->id,
            'Uji Coba Notifikasi SIGAP',
            'Push notification aktif dan berhasil diterima pada '.now()->format('H:i:s').'.',
            [
                'type' => 'fcm_test',
                'tag' => 'sigap-test-'.now()->timestamp,
            ],
            $targetUrl
        );

        if ($result['success'] === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim notifikasi ke FCM: '.($result['errors'][0] ?? 'Token tidak valid.'),
                'result' => $result,
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => "Notifikasi uji coba terkirim ke {$result['success']} perangkat.",
            'result' => $result,
        ]);
    }
}
