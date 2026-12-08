<?php

use App\Http\Controllers\AsistenAiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Masyarakat\FcmTokenController;
use App\Http\Controllers\Publik\VerifikasiController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

// Portal publik (tanpa login)
require __DIR__.'/publik.php';

// Verifikasi publik keaslian QR surat resmi
Route::get('/verifikasi/{token}', [VerifikasiController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('verifikasi.show');

// Asisten AI Publik aman di Landing Page (khusus info publik desa, tanpa data personal)
Route::post('/tanya-sigap', [AsistenAiController::class, 'askPublic'])
    ->middleware('throttle:25,1')
    ->name('publik.asisten.ask');

// Halaman penuh mandiri SIGAP (berfungsi untuk pengunjung publik & pengguna login)
Route::get('/tanya-sigap', [AsistenAiController::class, 'page'])->name('sigap.chat');

// Konfigurasi Firebase JS untuk Service Worker Web Push
Route::get('/firebase-config.js', [FcmTokenController::class, 'configJs'])->name('firebase.config-js');

// Autentikasi lokal & Google OAuth
require __DIR__.'/auth.php';

// Area terautentikasi per role
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Registrasi FCM token untuk semua role terautentikasi (Masyarakat, RT, Kades, Admin)
    Route::post('/fcm-token', [FcmTokenController::class, 'store'])->name('fcm-token.store');
    Route::delete('/fcm-token', [FcmTokenController::class, 'destroy'])->name('fcm-token.destroy');
    Route::get('/fcm-token', [FcmTokenController::class, 'index'])->name('fcm-token.index');

    // Asisten AI terotorisasi per role (Masyarakat, RT, Kades, Admin)
    Route::post('/asisten/tanya', [AsistenAiController::class, 'ask'])
        ->middleware([EnsureUserIsActive::class, 'throttle:30,1'])
        ->name('asisten.ask');

    require __DIR__.'/admin.php';
    require __DIR__.'/surat.php';
    require __DIR__.'/masyarakat.php'; // Pekerjaan 3
    require __DIR__.'/rt.php';         // Pekerjaan 4
    require __DIR__.'/kades.php';
});
