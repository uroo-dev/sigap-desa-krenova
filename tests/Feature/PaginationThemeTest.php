<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Livewire\Admin\BeritaTable;
use App\Models\Berita;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaginationThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_paginator_uses_sigap_indonesian_theme(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $kategori = KategoriLaporan::create(['nama' => 'Infrastruktur', 'slug' => 'infrastruktur']);

        for ($i = 1; $i <= 18; $i++) {
            Laporan::create([
                'nomor_laporan' => sprintf('LAP-PG-%03d', $i),
                'user_id' => $admin->id,
                'kategori_id' => $kategori->id,
                'rt_id' => $rt->id,
                'judul' => 'Laporan Uji Paginasi '.$i,
                'deskripsi' => 'Deskripsi uji paginasi nomor '.$i,
                'latitude' => -7.15 + ($i * 0.001),
                'longitude' => 110.14 + ($i * 0.001),
                'status' => LaporanStatus::DIVERIFIKASI_RT->value,
            ]);
        }

        $this->get(route('publik.laporan'))
            ->assertOk()
            ->assertSee('Navigasi Halaman')
            ->assertSee('Menampilkan')
            ->assertSee('from-primary')
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertDontSee('Showing');
    }

    public function test_livewire_paginator_uses_sigap_indonesian_theme(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        for ($i = 1; $i <= 24; $i++) {
            Berita::create([
                'judul' => 'Berita Paginasi '.$i,
                'slug' => 'berita-paginasi-'.$i,
                'isi' => 'Konten berita '.$i,
                'tipe' => 'berita',
                'published_at' => now()->subMinutes($i),
                'user_id' => $admin->id,
            ]);
        }

        Livewire::actingAs($admin)
            ->test(BeritaTable::class)
            ->assertSee('Navigasi Halaman')
            ->assertSee('Menampilkan')
            ->assertSee('from-primary')
            ->assertSee('gotoPage')
            ->assertDontSee('Showing');
    }
}
