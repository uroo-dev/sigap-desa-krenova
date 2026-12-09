<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_laporan', function (Blueprint $table): void {
            $table->string('prioritas_bawaan', 20)
                ->default('sedang')
                ->after('ikon');
        });

        Schema::table('laporan', function (Blueprint $table): void {
            $table->unsignedSmallInteger('peringkat_prioritas')
                ->nullable()
                ->after('prioritas');
        });
    }

    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table): void {
            $table->dropColumn('peringkat_prioritas');
        });

        Schema::table('kategori_laporan', function (Blueprint $table): void {
            $table->dropColumn('prioritas_bawaan');
        });
    }
};
