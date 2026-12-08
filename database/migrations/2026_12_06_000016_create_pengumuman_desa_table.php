<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman_desa', function (Blueprint $table): void {
            $table->id();
            $table->string('judul');
            $table->text('isi');
            $table->string('tipe', 16)->default('rt'); // 'rt' | 'semua'
            $table->foreignId('rt_id')->nullable()->constrained('wilayah')->cascadeOnDelete();
            $table->foreignId('published_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->index(['tipe', 'is_active']);
            $table->index(['rt_id', 'is_active']);
            $table->index(['published_at', 'expires_at']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_desa');
    }
};
