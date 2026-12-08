<?php

use App\Http\Controllers\Admin\AdminLaporanController;
use App\Http\Controllers\Admin\AparaturDesaController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BeritaController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\JenisSuratController;
use App\Http\Controllers\Admin\KategoriLaporanController;
use App\Http\Controllers\Admin\KeluargaController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MasyarakatController;
use App\Http\Controllers\Admin\PengaturanDesaController;
use App\Http\Controllers\Admin\ProfilAdminController;
use App\Http\Controllers\Admin\RoleMatrixController;
use App\Http\Controllers\Admin\StrukturJabatanController;
use App\Http\Controllers\Admin\SuratController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WargaController;
use App\Http\Controllers\Admin\WilayahController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [DashboardAdminController::class, 'index'])
            ->name('dashboard')
            ->middleware('perm:admin.dashboard.view');

        // Pengguna & Akun
        Route::get('users', [UserController::class, 'index'])->name('users.index')->middleware('perm:admin.users.view');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create')->middleware('perm:admin.users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store')->middleware('perm:admin.users.create');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit')->middleware('perm:admin.users.edit');
        Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('perm:admin.users.edit');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('perm:admin.users.delete');

        // Manajemen Role & Permission Matrix
        Route::get('roles', [RoleMatrixController::class, 'index'])->name('roles.index')->middleware('perm:admin.roles.view');

        // Wilayah & GIS
        Route::get('wilayah', [WilayahController::class, 'index'])->name('wilayah.index')->middleware('perm:admin.wilayah.view');
        Route::get('wilayah/template-resmi', [WilayahController::class, 'templateResmi'])->name('wilayah.template-resmi')->middleware('perm:admin.wilayah.view|admin.wilayah.create|admin.wilayah.edit');
        Route::post('wilayah/parse-shapefile', [WilayahController::class, 'parseShapefile'])->name('wilayah.parse-shapefile')->middleware('perm:admin.wilayah.create|admin.wilayah.edit');
        Route::get('wilayah/{wilayah}/geojson', [WilayahController::class, 'exportGeojson'])->name('wilayah.geojson')->middleware('perm:admin.wilayah.view');
        Route::get('wilayah/create', [WilayahController::class, 'create'])->name('wilayah.create')->middleware('perm:admin.wilayah.create');
        Route::post('wilayah', [WilayahController::class, 'store'])->name('wilayah.store')->middleware('perm:admin.wilayah.create');
        Route::get('wilayah/{wilayah}/edit', [WilayahController::class, 'edit'])->name('wilayah.edit')->middleware('perm:admin.wilayah.edit');
        Route::match(['put', 'patch'], 'wilayah/{wilayah}', [WilayahController::class, 'update'])->name('wilayah.update')->middleware('perm:admin.wilayah.edit');
        Route::delete('wilayah/{wilayah}', [WilayahController::class, 'destroy'])->name('wilayah.destroy')->middleware('perm:admin.wilayah.delete');

        // Aparatur Desa & Struktur Jabatan Bagan
        Route::get('aparatur', [AparaturDesaController::class, 'index'])->name('aparatur.index')->middleware('perm:admin.aparatur.view');
        Route::post('aparatur/jabatan', [StrukturJabatanController::class, 'store'])->name('aparatur.jabatan.store')->middleware('perm:admin.aparatur.create');
        Route::match(['put', 'patch'], 'aparatur/jabatan/{jabatan}', [StrukturJabatanController::class, 'update'])->name('aparatur.jabatan.update')->middleware('perm:admin.aparatur.edit');
        Route::delete('aparatur/jabatan/{jabatan}', [StrukturJabatanController::class, 'destroy'])->name('aparatur.jabatan.destroy')->middleware('perm:admin.aparatur.delete');
        Route::get('aparatur/create', [AparaturDesaController::class, 'create'])->name('aparatur.create')->middleware('perm:admin.aparatur.create');
        Route::post('aparatur', [AparaturDesaController::class, 'store'])->name('aparatur.store')->middleware('perm:admin.aparatur.create');
        Route::get('aparatur/{aparatur}/sk', [AparaturDesaController::class, 'skPengangkatan'])->name('aparatur.sk')->middleware('perm:admin.aparatur.view');
        Route::get('aparatur/{aparatur}/edit', [AparaturDesaController::class, 'edit'])->name('aparatur.edit')->middleware('perm:admin.aparatur.edit');
        Route::match(['put', 'patch'], 'aparatur/{aparatur}', [AparaturDesaController::class, 'update'])->name('aparatur.update')->middleware('perm:admin.aparatur.edit');
        Route::delete('aparatur/{aparatur}', [AparaturDesaController::class, 'destroy'])->name('aparatur.destroy')->middleware('perm:admin.aparatur.delete');

        // Kategori Laporan
        Route::get('kategori-laporan', [KategoriLaporanController::class, 'index'])->name('kategori-laporan.index')->middleware('perm:admin.kategori_laporan.view');
        Route::get('kategori-laporan/create', [KategoriLaporanController::class, 'create'])->name('kategori-laporan.create')->middleware('perm:admin.kategori_laporan.create');
        Route::post('kategori-laporan', [KategoriLaporanController::class, 'store'])->name('kategori-laporan.store')->middleware('perm:admin.kategori_laporan.create');
        Route::get('kategori-laporan/{kategori_laporan}/edit', [KategoriLaporanController::class, 'edit'])->name('kategori-laporan.edit')->middleware('perm:admin.kategori_laporan.edit');
        Route::match(['put', 'patch'], 'kategori-laporan/{kategori_laporan}', [KategoriLaporanController::class, 'update'])->name('kategori-laporan.update')->middleware('perm:admin.kategori_laporan.edit');
        Route::delete('kategori-laporan/{kategori_laporan}', [KategoriLaporanController::class, 'destroy'])->name('kategori-laporan.destroy')->middleware('perm:admin.kategori_laporan.delete');

        // Jenis & Template Surat
        Route::get('jenis-surat', [JenisSuratController::class, 'index'])->name('jenis-surat.index')->middleware('perm:admin.jenis_surat.view');
        Route::post('jenis-surat/preview-live', [JenisSuratController::class, 'previewLive'])->name('jenis-surat.preview-live')->middleware('perm:admin.jenis_surat.view|admin.jenis_surat.create|admin.jenis_surat.edit');
        Route::get('jenis-surat/{jenis_surat}/preview-pdf', [JenisSuratController::class, 'previewPdf'])->name('jenis-surat.preview-pdf')->middleware('perm:admin.jenis_surat.view|admin.jenis_surat.edit');
        Route::get('jenis-surat/create', [JenisSuratController::class, 'create'])->name('jenis-surat.create')->middleware('perm:admin.jenis_surat.create');
        Route::post('jenis-surat', [JenisSuratController::class, 'store'])->name('jenis-surat.store')->middleware('perm:admin.jenis_surat.create');
        Route::get('jenis-surat/{jenis_surat}/edit', [JenisSuratController::class, 'edit'])->name('jenis-surat.edit')->middleware('perm:admin.jenis_surat.edit');
        Route::match(['put', 'patch'], 'jenis-surat/{jenis_surat}', [JenisSuratController::class, 'update'])->name('jenis-surat.update')->middleware('perm:admin.jenis_surat.edit');
        Route::delete('jenis-surat/{jenis_surat}', [JenisSuratController::class, 'destroy'])->name('jenis-surat.destroy')->middleware('perm:admin.jenis_surat.delete');

        // Berita & Publikasi
        Route::get('berita', [BeritaController::class, 'index'])->name('berita.index')->middleware('perm:admin.berita.view|admin.berita.manage');
        Route::get('berita/create', [BeritaController::class, 'create'])->name('berita.create')->middleware('perm:admin.berita.manage');
        Route::post('berita', [BeritaController::class, 'store'])->name('berita.store')->middleware('perm:admin.berita.manage');
        Route::get('berita/{berita}/edit', [BeritaController::class, 'edit'])->name('berita.edit')->middleware('perm:admin.berita.manage');
        Route::match(['put', 'patch'], 'berita/{berita}', [BeritaController::class, 'update'])->name('berita.update')->middleware('perm:admin.berita.manage');
        Route::delete('berita/{berita}', [BeritaController::class, 'destroy'])->name('berita.destroy')->middleware('perm:admin.berita.manage');

        // Pengaturan Desa
        Route::get('pengaturan-desa', [PengaturanDesaController::class, 'edit'])->name('pengaturan.edit')->middleware('perm:admin.pengaturan.edit');
        Route::put('pengaturan-desa', [PengaturanDesaController::class, 'update'])->name('pengaturan.update')->middleware('perm:admin.pengaturan.edit');
        Route::post('pengaturan-desa/test-ai', [PengaturanDesaController::class, 'testAi'])->name('pengaturan.test-ai')->middleware('perm:admin.pengaturan.edit');
        Route::post('pengaturan-desa/test-whatsapp', [PengaturanDesaController::class, 'testWhatsapp'])->name('pengaturan.test-whatsapp')->middleware('perm:admin.pengaturan.edit');

        // Monitoring Laporan & Arsip Surat
        Route::get('laporan', [AdminLaporanController::class, 'index'])->name('laporan.index')->middleware('perm:admin.laporan.view');
        Route::get('laporan/export', [AdminLaporanController::class, 'exportCsv'])->name('laporan.export')->middleware('perm:admin.laporan.export');

        Route::get('surat', [SuratController::class, 'index'])->name('surat.index')->middleware('perm:admin.surat.view');
        Route::get('surat/{surat}', [SuratController::class, 'show'])->name('surat.show')->middleware('perm:admin.surat.view');
        Route::get('surat/{surat}/preview', [SuratController::class, 'preview'])->name('surat.preview')->middleware('perm:admin.surat.view');
        Route::post('surat/{surat}/generate', [SuratController::class, 'generate'])->name('surat.generate')->middleware('perm:admin.surat.generate');
        Route::get('surat/{surat}/download', [SuratController::class, 'download'])->name('surat.download')->middleware('perm:admin.surat.view|admin.surat.generate');

        // Data Masyarakat (Penduduk, KK, Kelahiran, Kematian & Mutasi)
        Route::get('masyarakat', [MasyarakatController::class, 'index'])->name('masyarakat.index')->middleware('perm:admin.warga.view');
        Route::post('masyarakat/mutasi', [MasyarakatController::class, 'storeMutasiDirect'])->name('masyarakat.mutasi.store')->middleware('perm:admin.warga.edit');
        Route::get('masyarakat/validasi', [MasyarakatController::class, 'validasi'])->name('masyarakat.validasi')->middleware('perm:admin.warga.view');
        Route::get('masyarakat/warga/lookup-nik', [WargaController::class, 'lookupNik'])->name('masyarakat.warga.lookup-nik')->middleware('perm:admin.warga.view|admin.aparatur.create|admin.aparatur.edit|admin.users.create|admin.users.edit');
        Route::post('masyarakat/warga/import', [WargaController::class, 'import'])->name('masyarakat.warga.import')->middleware('perm:admin.warga.export|admin.warga.create');
        Route::get('masyarakat/warga/export', [WargaController::class, 'export'])->name('masyarakat.warga.export')->middleware('perm:admin.warga.export');
        Route::get('masyarakat/warga/{warga}/ktp', [WargaController::class, 'fotoKtp'])->name('masyarakat.warga.ktp')->middleware('perm:admin.warga.view_nik');
        Route::get('masyarakat/warga/{warga}/preview', [WargaController::class, 'preview'])->name('masyarakat.warga.preview')->middleware('perm:admin.warga.view');
        Route::post('masyarakat/warga/{warga}/mutasi', [WargaController::class, 'storeMutasi'])->name('masyarakat.warga.mutasi')->middleware('perm:admin.warga.edit');
        Route::get('masyarakat/warga', [WargaController::class, 'index'])->name('masyarakat.warga.index')->middleware('perm:admin.warga.view');
        Route::get('masyarakat/warga/create', [WargaController::class, 'create'])->name('masyarakat.warga.create')->middleware('perm:admin.warga.create');
        Route::post('masyarakat/warga', [WargaController::class, 'store'])->name('masyarakat.warga.store')->middleware('perm:admin.warga.create');
        Route::get('masyarakat/warga/{warga}', [WargaController::class, 'show'])->name('masyarakat.warga.show')->middleware('perm:admin.warga.view');
        Route::get('masyarakat/warga/{warga}/edit', [WargaController::class, 'edit'])->name('masyarakat.warga.edit')->middleware('perm:admin.warga.edit');
        Route::match(['put', 'patch'], 'masyarakat/warga/{warga}', [WargaController::class, 'update'])->name('masyarakat.warga.update')->middleware('perm:admin.warga.edit');
        Route::delete('masyarakat/warga/{warga}', [WargaController::class, 'destroy'])->name('masyarakat.warga.destroy')->middleware('perm:admin.warga.delete');

        Route::get('masyarakat/keluarga/lookup', [KeluargaController::class, 'lookup'])->name('masyarakat.keluarga.lookup')->middleware('perm:admin.warga.view');
        Route::get('masyarakat/keluarga/export', [KeluargaController::class, 'export'])->name('masyarakat.keluarga.export')->middleware('perm:admin.warga.export');
        Route::get('masyarakat/keluarga', [KeluargaController::class, 'index'])->name('masyarakat.keluarga.index')->middleware('perm:admin.warga.view');
        Route::get('masyarakat/keluarga/create', [KeluargaController::class, 'create'])->name('masyarakat.keluarga.create')->middleware('perm:admin.warga.create');
        Route::post('masyarakat/keluarga', [KeluargaController::class, 'store'])->name('masyarakat.keluarga.store')->middleware('perm:admin.warga.create');
        Route::get('masyarakat/keluarga/{keluarga}', [KeluargaController::class, 'show'])->name('masyarakat.keluarga.show')->middleware('perm:admin.warga.view');
        Route::get('masyarakat/keluarga/{keluarga}/preview', [KeluargaController::class, 'preview'])->name('masyarakat.keluarga.preview')->middleware('perm:admin.warga.view');
        Route::post('masyarakat/keluarga/{keluarga}/anggota', [KeluargaController::class, 'storeAnggota'])->name('masyarakat.keluarga.anggota.store')->middleware('perm:admin.warga.edit|admin.warga.create');
        Route::delete('masyarakat/keluarga/{keluarga}/anggota/{warga}', [KeluargaController::class, 'removeAnggota'])->name('masyarakat.keluarga.anggota.remove')->middleware('perm:admin.warga.edit');
        Route::get('masyarakat/keluarga/{keluarga}/edit', [KeluargaController::class, 'edit'])->name('masyarakat.keluarga.edit')->middleware('perm:admin.warga.edit');
        Route::match(['put', 'patch'], 'masyarakat/keluarga/{keluarga}', [KeluargaController::class, 'update'])->name('masyarakat.keluarga.update')->middleware('perm:admin.warga.edit');
        Route::delete('masyarakat/keluarga/{keluarga}', [KeluargaController::class, 'destroy'])->name('masyarakat.keluarga.destroy')->middleware('perm:admin.warga.delete');

        // Fasilitas Desa
        Route::get('fasilitas', [FasilitasController::class, 'index'])->name('fasilitas.index')->middleware('perm:admin.fasilitas.view');

        // Log & Backup
        Route::get('log', [LogController::class, 'index'])->name('log.index')->middleware('perm:admin.log.view');
        Route::get('log/akses-pribadi', [LogController::class, 'aksesPribadi'])->name('log.akses-pribadi')->middleware('perm:admin.log.view');

        Route::get('backup', [BackupController::class, 'index'])->name('backup.index')->middleware('perm:admin.backup.manage');
        Route::post('backup', [BackupController::class, 'run'])->name('backup.run')->middleware('perm:admin.backup.manage');
        Route::get('backup/download/{file}', [BackupController::class, 'download'])
            ->where('file', '.*')
            ->name('backup.download')
            ->middleware('perm:admin.backup.manage');
        Route::delete('backup/{file}', [BackupController::class, 'destroy'])
            ->where('file', '.*')
            ->name('backup.destroy')
            ->middleware('perm:admin.backup.manage');

        // Profil Admin
        Route::get('profil', [ProfilAdminController::class, 'edit'])->name('profil.edit')->middleware('perm:admin.dashboard.view');
        Route::put('profil', [ProfilAdminController::class, 'update'])->name('profil.update')->middleware('perm:admin.dashboard.view');
        Route::post('profil/avatar', [ProfilAdminController::class, 'updateAvatar'])->name('profil.avatar')->middleware('perm:admin.dashboard.view');
        Route::put('profil/password', [ProfilAdminController::class, 'updatePassword'])->name('profil.password')->middleware('perm:admin.dashboard.view');
        Route::delete('profil/sessions/{sessionId?}', [ProfilAdminController::class, 'destroySession'])->name('profil.sessions.destroy')->middleware('perm:admin.dashboard.view');
    });
