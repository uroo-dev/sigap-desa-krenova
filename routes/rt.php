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
        Route::get('/', [DashboardRtController::class, 'index'])
            ->name('dashboard')
            ->middleware('perm:rt.dashboard.view');

        // Laporan RT
        Route::get('/laporan', [LaporanRtController::class, 'index'])->name('laporan.index')->middleware('perm:rt.laporan.view');
        Route::get('/laporan/{laporan}', [LaporanRtController::class, 'show'])->name('laporan.show')->middleware('perm:rt.laporan.view');
        Route::post('/laporan/{laporan}/prioritas', [LaporanRtController::class, 'updatePrioritas'])->name('laporan.prioritas')->middleware('perm:rt.laporan.verify');
        Route::post('/laporan/{laporan}/verifikasi', [LaporanRtController::class, 'verifikasi'])->name('laporan.verifikasi')->middleware('perm:rt.laporan.verify');
        Route::post('/laporan/{laporan}/tolak', [LaporanRtController::class, 'tolak'])->name('laporan.tolak')->middleware('perm:rt.laporan.verify');
        Route::post('/laporan/{laporan}/progress', [LaporanRtController::class, 'updateProgress'])->name('laporan.progress')->middleware('perm:rt.laporan.verify');
        Route::post('/laporan/{laporan}/selesai', [LaporanRtController::class, 'tandaiSelesai'])->name('laporan.selesai')->middleware('perm:rt.laporan.verify');
        Route::post('/laporan/{laporan}/ajukan-kades', [LaporanRtController::class, 'ajukanKeKades'])->name('laporan.ajukan-kades')->middleware('perm:rt.laporan.verify');

        // Pengantar Surat RT
        Route::get('/surat', [SuratRtController::class, 'index'])->name('surat.index')->middleware('perm:rt.surat.view');
        Route::get('/surat/{surat}', [SuratRtController::class, 'show'])->name('surat.show')->middleware('perm:rt.surat.view');
        Route::get('/surat/{surat}/preview', [SuratRtController::class, 'preview'])->name('surat.preview')->middleware('perm:rt.surat.view');
        Route::get('/surat/{surat}/berkas/{index}', [SuratRtController::class, 'berkas'])->name('surat.berkas')->middleware('perm:rt.surat.view');
        Route::post('/surat/{surat}/approve', [SuratRtController::class, 'approve'])->name('surat.approve')->middleware('perm:rt.surat.approve');
        Route::post('/surat/{surat}/reject', [SuratRtController::class, 'reject'])->name('surat.reject')->middleware('perm:rt.surat.approve');

        // Data Warga & Keluarga RT
        Route::get('/warga', [WargaRtController::class, 'index'])->name('warga.index')->middleware('perm:rt.warga.view');
        Route::get('/warga/{warga}', [WargaRtController::class, 'show'])->name('warga.show')->middleware('perm:rt.warga.view');
        Route::post('/warga/{warga}/mutasi', [WargaRtController::class, 'storeMutasi'])->name('warga.mutasi')->middleware('perm:rt.warga.mutasi');
        Route::post('/warga/{warga}/perubahan', [WargaRtController::class, 'storePerubahan'])->name('warga.perubahan')->middleware('perm:rt.warga.mutasi');

        // Peninjauan Ulang RT
        Route::get('/peninjauan', [PeninjauanRtController::class, 'index'])->name('peninjauan.index')->middleware('perm:rt.peninjauan.view');
        Route::post('/peninjauan/{laporan}', [PeninjauanRtController::class, 'proses'])->name('peninjauan.proses')->middleware('perm:rt.peninjauan.view');

        // Riwayat Penanganan RT
        Route::get('/riwayat', [RiwayatRtController::class, 'index'])->name('riwayat.index')->middleware('perm:rt.riwayat.view');
        Route::get('/riwayat/export', [RiwayatRtController::class, 'exportCsv'])->name('riwayat.export')->middleware('perm:rt.riwayat.view');

        // Notifikasi & Profil RT
        Route::get('/notifikasi', [NotifikasiRtController::class, 'index'])->name('notifikasi.index')->middleware('perm:rt.notifikasi.view');
        Route::post('/notifikasi/read-all', [NotifikasiRtController::class, 'markAllRead'])->name('notifikasi.read-all')->middleware('perm:rt.notifikasi.view');
        Route::get('/notifikasi/{notifikasi}', [NotifikasiRtController::class, 'show'])->name('notifikasi.show')->middleware('perm:rt.notifikasi.view');
        Route::post('/notifikasi/{notifikasi}/read', [NotifikasiRtController::class, 'markRead'])->name('notifikasi.read')->middleware('perm:rt.notifikasi.view');
        Route::delete('/notifikasi/{notifikasi}', [NotifikasiRtController::class, 'destroy'])->name('notifikasi.destroy')->middleware('perm:rt.notifikasi.view');
        Route::get('/profil', [ProfilRtController::class, 'edit'])->name('profil.edit')->middleware('perm:rt.profil.edit');
        Route::put('/profil', [ProfilRtController::class, 'update'])->name('profil.update')->middleware('perm:rt.profil.edit');
        Route::post('/profil/avatar', [ProfilRtController::class, 'updateAvatar'])->name('profil.avatar')->middleware('perm:rt.profil.edit');
        Route::put('/profil/password', [ProfilRtController::class, 'updatePassword'])->name('profil.password');
        Route::delete('/profil/sessions/{sessionId?}', [ProfilRtController::class, 'destroySession'])->name('profil.sessions.destroy')->middleware('perm:rt.profil.edit');
    });
