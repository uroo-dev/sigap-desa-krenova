<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'laporan_status_created_idx');
            $table->index(['user_id', 'status', 'created_at'], 'laporan_user_status_created_idx');
            $table->index(['latitude', 'longitude', 'status'], 'laporan_geo_status_idx');
        });

        Schema::table('surat', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'surat_status_created_idx');
            $table->index(['user_id', 'status', 'created_at'], 'surat_user_status_created_idx');
        });

        Schema::table('warga', function (Blueprint $table): void {
            $table->index(['rt_id', 'status_kependudukan'], 'warga_rt_status_idx');
            $table->index('keluarga_id', 'warga_keluarga_idx');
        });

        Schema::table('wilayah', function (Blueprint $table): void {
            $table->index(['tipe', 'nama'], 'wilayah_tipe_nama_idx');
            $table->index('dusun_id', 'wilayah_dusun_idx');
        });

        Schema::table('fasilitas_desa', function (Blueprint $table): void {
            $table->index(['latitude', 'longitude'], 'fasilitas_geo_idx');
        });

        Schema::table('potensi_desa', function (Blueprint $table): void {
            $table->index(['aktif', 'tipe'], 'potensi_aktif_tipe_idx');
        });

        Schema::table('notifikasi', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'notifikasi_user_created_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['is_active', 'rt_id'], 'users_active_rt_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_active_rt_idx');
        });

        Schema::table('notifikasi', function (Blueprint $table): void {
            $table->dropIndex('notifikasi_user_created_idx');
        });

        Schema::table('potensi_desa', function (Blueprint $table): void {
            $table->dropIndex('potensi_aktif_tipe_idx');
        });

        Schema::table('fasilitas_desa', function (Blueprint $table): void {
            $table->dropIndex('fasilitas_geo_idx');
        });

        Schema::table('wilayah', function (Blueprint $table): void {
            $table->dropIndex('wilayah_tipe_nama_idx');
            $table->dropIndex('wilayah_dusun_idx');
        });

        Schema::table('warga', function (Blueprint $table): void {
            $table->dropIndex('warga_rt_status_idx');
            $table->dropIndex('warga_keluarga_idx');
        });

        Schema::table('surat', function (Blueprint $table): void {
            $table->dropIndex('surat_status_created_idx');
            $table->dropIndex('surat_user_status_created_idx');
        });

        Schema::table('laporan', function (Blueprint $table): void {
            $table->dropIndex('laporan_status_created_idx');
            $table->dropIndex('laporan_user_status_created_idx');
            $table->dropIndex('laporan_geo_status_idx');
        });
    }
};
