<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table): void {
            $table->unsignedInteger('poin_laporan')->default(1)->after('prioritas');
            $table->boolean('ai_verified')->nullable()->after('poin_laporan');
            $table->string('ai_urgensi', 20)->nullable()->after('ai_verified');
            $table->unsignedTinyInteger('ai_skor_urgensi')->nullable()->after('ai_urgensi');
            $table->text('ai_ringkasan')->nullable()->after('ai_skor_urgensi');
            $table->timestamp('ai_analyzed_at')->nullable()->after('ai_ringkasan');

            $table->index(['rt_id', 'kategori_id', 'status']);
        });

        Schema::create('laporan_pendukung', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->text('alamat_lokasi')->nullable();
            $table->string('foto')->nullable();
            $table->unsignedInteger('jarak_meter')->nullable();
            $table->text('catatan_ai')->nullable();
            $table->timestamps();

            $table->index(['laporan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pendukung');

        Schema::table('laporan', function (Blueprint $table): void {
            $table->dropIndex(['rt_id', 'kategori_id', 'status']);
            $table->dropColumn([
                'poin_laporan',
                'ai_verified',
                'ai_urgensi',
                'ai_skor_urgensi',
                'ai_ringkasan',
                'ai_analyzed_at',
            ]);
        });
    }
};
