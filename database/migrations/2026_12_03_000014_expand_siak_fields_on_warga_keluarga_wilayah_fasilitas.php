<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga', function (Blueprint $table): void {
            $table->string('pendidikan', 40)->nullable()->after('pekerjaan');
            $table->string('status_perkawinan', 30)->nullable()->after('pendidikan');
            $table->string('status_keluarga', 40)->default('kepala_keluarga')->change();
            $table->string('status_kependudukan', 30)->default('aktif')->change();
            $table->string('golongan_darah', 20)->nullable()->after('status_kependudukan');
            $table->string('kewarganegaraan', 10)->default('WNI')->after('golongan_darah');
            $table->string('no_akta_lahir', 64)->nullable()->after('kewarganegaraan');
            $table->string('no_akta_nikah', 64)->nullable()->after('no_akta_lahir');
            $table->string('foto_ktp')->nullable()->after('no_hp');
            $table->string('disabilitas', 60)->nullable()->after('foto_ktp');
            $table->softDeletes();
        });

        Schema::table('keluarga', function (Blueprint $table): void {
            $table->foreignId('kepala_warga_id')
                ->nullable()
                ->after('rt_id')
                ->constrained('warga')
                ->nullOnDelete();
            $table->date('tanggal_terbit_kk')->nullable()->after('alamat');
            $table->string('status_kk', 25)->default('aktif')->after('tanggal_terbit_kk');
            $table->string('kode_klasifikasi', 40)->nullable()->after('status_kk');
            $table->softDeletes();
        });

        Schema::table('wilayah', function (Blueprint $table): void {
            $table->foreignId('dusun_id')
                ->nullable()
                ->after('parent_id')
                ->constrained('wilayah')
                ->nullOnDelete();
            $table->foreignId('kepala_user_id')
                ->nullable()
                ->after('kode')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_ketua', 120)->nullable()->after('kepala_user_id');
            $table->decimal('luas_ha', 10, 4)->nullable()->after('nama_ketua');
            $table->text('keterangan')->nullable()->after('luas_ha');
        });

        Schema::table('fasilitas_desa', function (Blueprint $table): void {
            $table->string('kategori', 64)->default('umum')->change();
            $table->foreignId('rt_id')
                ->nullable()
                ->after('kategori')
                ->constrained('wilayah')
                ->nullOnDelete();
            $table->json('foto_galeri')->nullable()->after('foto');
            $table->string('kondisi', 30)->default('baik')->after('alamat');
            $table->string('status_kepemilikan', 30)->default('milik_desa')->after('kondisi');
            $table->unsignedSmallInteger('tahun_dibangun')->nullable()->after('status_kepemilikan');
            $table->string('penanggung_jawab', 120)->nullable()->after('tahun_dibangun');
            $table->string('kontak', 40)->nullable()->after('penanggung_jawab');
        });
    }

    public function down(): void
    {
        Schema::table('fasilitas_desa', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('rt_id');
            $table->dropColumn([
                'foto_galeri',
                'kondisi',
                'status_kepemilikan',
                'tahun_dibangun',
                'penanggung_jawab',
                'kontak',
            ]);
        });

        Schema::table('wilayah', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('kepala_user_id');
            $table->dropConstrainedForeignId('dusun_id');
            $table->dropColumn(['nama_ketua', 'luas_ha', 'keterangan']);
        });

        Schema::table('keluarga', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('kepala_warga_id');
            $table->dropColumn(['tanggal_terbit_kk', 'status_kk', 'kode_klasifikasi', 'deleted_at']);
        });

        Schema::table('warga', function (Blueprint $table): void {
            $table->dropColumn([
                'pendidikan',
                'status_perkawinan',
                'golongan_darah',
                'kewarganegaraan',
                'no_akta_lahir',
                'no_akta_nikah',
                'foto_ktp',
                'disabilitas',
                'deleted_at',
            ]);
        });
    }
};
