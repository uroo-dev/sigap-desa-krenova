<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->string('jalur_penanganan', 20)->nullable()->after('catatan_rt');
            $table->json('foto_verifikasi')->nullable()->after('jalur_penanganan');
            $table->text('rekomendasi_kades')->nullable()->after('foto_verifikasi');
            $table->string('urgensi', 20)->nullable()->after('rekomendasi_kades');
            $table->string('foto_sebelum')->nullable()->after('urgensi');
            $table->string('foto_sesudah')->nullable()->after('foto_sebelum');
            $table->text('catatan_penyelesaian')->nullable()->after('foto_sesudah');
        });

        Schema::create('laporan_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporan')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('catatan');
            $table->json('foto')->nullable();
            $table->timestamps();

            $table->index(['laporan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_progress');

        Schema::table('laporan', function (Blueprint $table) {
            $table->dropColumn([
                'jalur_penanganan',
                'foto_verifikasi',
                'rekomendasi_kades',
                'urgensi',
                'foto_sebelum',
                'foto_sesudah',
                'catatan_penyelesaian',
            ]);
        });
    }
};
