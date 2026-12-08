<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PengaturanSeeder::class,
            WilayahSeeder::class,
            KategoriLaporanSeeder::class,
            JenisSuratSeeder::class,
            BeritaSeeder::class,
            FasilitasSeeder::class,
            StrukturJabatanSeeder::class,
            AparaturDesaSeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call([
                KadesTestSeeder::class,
                RtTestSeeder::class,
                MasyarakatTestSeeder::class,
                DummyDataSeeder::class,
            ]);
        }
    }
}
