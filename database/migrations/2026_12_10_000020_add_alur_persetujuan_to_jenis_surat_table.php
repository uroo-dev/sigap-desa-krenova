<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table): void {
            $table->string('alur_persetujuan', 20)
                ->default('rt')
                ->after('kode_klasifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table): void {
            $table->dropColumn('alur_persetujuan');
        });
    }
};
