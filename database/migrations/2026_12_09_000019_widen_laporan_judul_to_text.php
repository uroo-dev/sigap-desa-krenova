<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table): void {
            $table->text('judul')->change();
        });

        Schema::table('laporan_pendukung', function (Blueprint $table): void {
            $table->text('judul')->change();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_pendukung', function (Blueprint $table): void {
            $table->string('judul')->change();
        });

        Schema::table('laporan', function (Blueprint $table): void {
            $table->string('judul')->change();
        });
    }
};
