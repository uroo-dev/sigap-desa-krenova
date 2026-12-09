<?php

use App\Http\Controllers\Kades\DashboardKadesController;
use App\Http\Controllers\Kades\InformasiKadesController;
use App\Http\Controllers\Kades\LaporanKadesController;
use App\Http\Controllers\Kades\MasyarakatKadesController;
use App\Http\Controllers\Kades\NotifikasiKadesController;
use App\Http\Controllers\Kades\PengumumanDesaController;
use App\Http\Controllers\Kades\PeninjauanController;
use App\Http\Controllers\Kades\ProfilKadesController;
use App\Http\Controllers\Kades\StatistikKadesController;
use App\Http\Controllers\Kades\SuratKadesController;
use Illuminate\Support\Facades\Route;

Route::prefix('kades')
    ->name('kades.')
    ->middleware(['role:kepala_desa'])
    ->group(function (): void {
        Route::get('/', [DashboardKadesController::class, 'index'])
            ->name('dashboard')
            ->middleware('perm:kades.dashboard.view');

        Route::get('/laporan', [LaporanKadesController::class, 'index'])->name('laporan.index')->middleware('perm:kades.laporan.view');
        Route::get('/laporan/{laporan}', [LaporanKadesController::class, 'show'])->name('laporan.show')->middleware('perm:kades.laporan.view');
        Route::post('/laporan/{laporan}/prioritas', [LaporanKadesController::class, 'updatePrioritas'])->name('laporan.prioritas')->middleware('perm:kades.laporan.verify');
        Route::post('/laporan/{laporan}/approve', [LaporanKadesController::class, 'approve'])->name('laporan.approve')->middleware('perm:kades.laporan.verify');
        Route::post('/laporan/{laporan}/reject', [LaporanKadesController::class, 'reject'])->name('laporan.reject')->middleware('perm:kades.laporan.verify');
        Route::post('/laporan/{laporan}/instruksi', [LaporanKadesController::class, 'instruksi'])->name('laporan.instruksi')->middleware('perm:kades.laporan.verify');
        Route::post('/laporan/{laporan}/validasi', [LaporanKadesController::class, 'validasi'])->name('laporan.validasi')->middleware('perm:kades.laporan.verify');

        Route::get('/peninjauan', [PeninjauanController::class, 'index'])->name('peninjauan.index')->middleware('perm:kades.peninjauan.view');
        Route::post('/peninjauan/{laporan}', [PeninjauanController::class, 'proses'])->name('peninjauan.proses')->middleware('perm:kades.peninjauan.view');

        Route::get('/surat', [SuratKadesController::class, 'index'])->name('surat.index')->middleware('perm:kades.surat.view');
        Route::get('/surat/{surat}', [SuratKadesController::class, 'show'])->name('surat.show')->middleware('perm:kades.surat.view');
        Route::get('/surat/{surat}/preview', [SuratKadesController::class, 'preview'])->name('surat.preview')->middleware('perm:kades.surat.view');
        Route::get('/surat/{surat}/download', [SuratKadesController::class, 'download'])->name('surat.download')->middleware('perm:kades.surat.view|kades.surat.approve');
        Route::post('/surat/{surat}/approve', [SuratKadesController::class, 'approve'])->name('surat.approve')->middleware('perm:kades.surat.approve');
        Route::post('/surat/{surat}/reject', [SuratKadesController::class, 'reject'])->name('surat.reject')->middleware('perm:kades.surat.approve');
        Route::post('/surat/{surat}/terbitkan', [SuratKadesController::class, 'terbitkan'])->name('surat.terbitkan')->middleware('perm:kades.surat.approve');

        Route::get('/masyarakat', [MasyarakatKadesController::class, 'index'])->name('masyarakat.index')->middleware('perm:kades.masyarakat.view');
        Route::get('/masyarakat/{warga}', [MasyarakatKadesController::class, 'show'])->name('masyarakat.show')->middleware('perm:kades.masyarakat.view');

        Route::get('/statistik', [StatistikKadesController::class, 'index'])->name('statistik.index')->middleware('perm:kades.statistik.view');
        Route::get('/statistik/export', [StatistikKadesController::class, 'exportCsv'])->name('statistik.export')->middleware('perm:kades.statistik.view');

        Route::get('/informasi', [InformasiKadesController::class, 'index'])->name('informasi.index')->middleware('perm:kades.informasi.view');

        Route::get('/pengumuman', [PengumumanDesaController::class, 'index'])->name('pengumuman.index')->middleware('perm:kades.pengumuman.view');
        Route::get('/pengumuman/create', [PengumumanDesaController::class, 'create'])->name('pengumuman.create')->middleware('perm:kades.pengumuman.create');
        Route::post('/pengumuman', [PengumumanDesaController::class, 'store'])->name('pengumuman.store')->middleware('perm:kades.pengumuman.create');
        Route::get('/pengumuman/{pengumuman}/edit', [PengumumanDesaController::class, 'edit'])->name('pengumuman.edit')->middleware('perm:kades.pengumuman.edit');
        Route::put('/pengumuman/{pengumuman}', [PengumumanDesaController::class, 'update'])->name('pengumuman.update')->middleware('perm:kades.pengumuman.edit');
        Route::delete('/pengumuman/{pengumuman}', [PengumumanDesaController::class, 'destroy'])->name('pengumuman.destroy')->middleware('perm:kades.pengumuman.delete');

        Route::get('/notifikasi', [NotifikasiKadesController::class, 'index'])->name('notifikasi.index')->middleware('perm:kades.notifikasi.view');
        Route::post('/notifikasi/read-all', [NotifikasiKadesController::class, 'markAllRead'])->name('notifikasi.read-all')->middleware('perm:kades.notifikasi.view');
        Route::get('/notifikasi/{notifikasi}', [NotifikasiKadesController::class, 'show'])->name('notifikasi.show')->middleware('perm:kades.notifikasi.view');
        Route::post('/notifikasi/{notifikasi}/read', [NotifikasiKadesController::class, 'markRead'])->name('notifikasi.read')->middleware('perm:kades.notifikasi.view');
        Route::delete('/notifikasi/{notifikasi}', [NotifikasiKadesController::class, 'destroy'])->name('notifikasi.destroy')->middleware('perm:kades.notifikasi.view');

        Route::get('/profil', [ProfilKadesController::class, 'edit'])->name('profil.edit')->middleware('perm:kades.profil.edit');
        Route::put('/profil', [ProfilKadesController::class, 'update'])->name('profil.update')->middleware('perm:kades.profil.edit');
        Route::post('/profil/avatar', [ProfilKadesController::class, 'updateAvatar'])->name('profil.avatar')->middleware('perm:kades.profil.edit');
        Route::put('/profil/password', [ProfilKadesController::class, 'updatePassword'])->name('profil.password')->middleware('perm:kades.profil.edit');
        Route::delete('/profil/sessions/{sessionId?}', [ProfilKadesController::class, 'destroySession'])->name('profil.sessions.destroy')->middleware('perm:kades.profil.edit');
    });
