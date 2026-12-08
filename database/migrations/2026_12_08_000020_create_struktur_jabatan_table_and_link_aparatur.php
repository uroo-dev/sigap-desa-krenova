<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('struktur_jabatan', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama', 120);
            $table->string('bagian', 30)->default('sekretariat')->index();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('struktur_jabatan')
                ->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(10);
            $table->boolean('wajib_wilayah')->default(false);
            $table->boolean('tampil_di_bagan')->default(true);
            $table->boolean('aktif')->default(true)->index();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('aparatur_desa', function (Blueprint $table): void {
            $table->foreignId('struktur_jabatan_id')
                ->nullable()
                ->after('parent_id')
                ->constrained('struktur_jabatan')
                ->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(10)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('aparatur_desa', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('struktur_jabatan_id');
            $table->dropColumn('urutan');
        });

        Schema::dropIfExists('struktur_jabatan');
    }
};
