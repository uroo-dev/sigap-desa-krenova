<?php

use App\Http\Controllers\Rt\DashboardRtController;
use App\Http\Controllers\Rt\LaporanRtController;
use App\Http\Controllers\Rt\NotifikasiRtController;
use App\Http\Controllers\Rt\PeninjauanRtController;
use App\Http\Controllers\Rt\ProfilRtController;
use App\Http\Controllers\Rt\RiwayatRtController;
use App\Http\Controllers\Rt\SuratRtController;
use App\Http\Controllers\Rt\WargaRtController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('rt')
    ->name('rt.')
    ->middleware(['role:ketua_rt', EnsureUserIsActive::class])
    ->group(function (): void {
        Route::get('/', [DashboardRtController::class, 'index'])->name('dashboard');

        // Laporan RT
        Route::get('/laporan', [LaporanRtController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{laporan}', [LaporanRtController::class, 'show'])->name('laporan.show');
        Route::post('/laporan/{laporan}/verifikasi', [LaporanRtController::class, 'verifikasi'])->name('laporan.verifikasi');
        Route::post('/laporan/{laporan}/tolak', [LaporanRtController::class, 'tolak'])->name('laporan.tolak');
        Route::post('/laporan/{laporan}/progress', [LaporanRtController::class, 'updateProgress'])->name('laporan.progress');
        Route::post('/laporan/{laporan}/selesai', [LaporanRtController::class, 'tandaiSelesai'])->name('laporan.selesai');
        Route::post('/laporan/{laporan}/ajukan-kades', [LaporanRtController::class, 'ajukanKeKades'])->name('laporan.ajukan-kades');

        // Pengantar Surat RT
        Route::get('/surat', [SuratRtController::class, 'index'])->name('surat.index');
        Route::get('/surat/{surat}', [SuratRtController::class, 'show'])->name('surat.show');
        Route::post('/surat/{surat}/approve', [SuratRtController::class, 'approve'])->name('surat.approve');
        Route::post('/surat/{surat}/reject', [SuratRtController::class, 'reject'])->name('surat.reject');

        // Data Warga RT
        Route::get('/warga', [WargaRtController::class, 'index'])->name('warga.index');
        Route::get('/warga/{warga}', [WargaRtController::class, 'show'])->name('warga.show');
        Route::post('/warga/{warga}/mutasi', [WargaRtController::class, 'storeMutasi'])->name('warga.mutasi');

        // Peninjauan Ulang RT
        Route::get('/peninjauan', [PeninjauanRtController::class, 'index'])->name('peninjauan.index');
        Route::post('/peninjauan/{laporan}', [PeninjauanRtController::class, 'proses'])->name('peninjauan.proses');

        // Riwayat Penanganan RT
        Route::get('/riwayat', [RiwayatRtController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/export', [RiwayatRtController::class, 'exportCsv'])->name('riwayat.export');

        // Notifikasi & Profil RT
        Route::get('/notifikasi', [NotifikasiRtController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/read-all', [NotifikasiRtController::class, 'markAllRead'])->name('notifikasi.read-all');
        Route::post('/notifikasi/{notifikasi}/read', [NotifikasiRtController::class, 'markRead'])->name('notifikasi.read');
        Route::get('/profil', [ProfilRtController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [ProfilRtController::class, 'update'])->name('profil.update');
        Route::put('/profil/password', [ProfilRtController::class, 'updatePassword'])->name('profil.password');
    });
