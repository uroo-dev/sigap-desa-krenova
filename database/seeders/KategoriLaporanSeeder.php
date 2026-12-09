<?php

namespace Database\Seeders;

use App\Enums\PrioritasLaporan;
use App\Models\KategoriLaporan;
use Illuminate\Database\Seeder;

class KategoriLaporanSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nama' => 'Jalan & Jembatan', 'slug' => 'jalan-jembatan', 'ikon' => 'road', 'prioritas_bawaan' => PrioritasLaporan::SEDANG->value, 'deskripsi' => 'Kerusakan jalan desa, talud, atau jembatan penghubung.'],
            ['nama' => 'Drainase & Banjir', 'slug' => 'drainase-banjir', 'ikon' => 'droplets', 'prioritas_bawaan' => PrioritasLaporan::TINGGI->value, 'deskripsi' => 'Saluran air tersumbat atau genangan di permukiman.'],
            ['nama' => 'Penerangan Jalan', 'slug' => 'penerangan-jalan', 'ikon' => 'lightbulb', 'prioritas_bawaan' => PrioritasLaporan::SEDANG->value, 'deskripsi' => 'Lampu penerangan jalan umum mati atau rusak.'],
            ['nama' => 'Kebersihan & Lingkungan', 'slug' => 'kebersihan-lingkungan', 'ikon' => 'trash-2', 'prioritas_bawaan' => PrioritasLaporan::RENDAH->value, 'deskripsi' => 'Permasalahan sampah liar dan kebersihan fasilitas umum.'],
            ['nama' => 'Air Bersih & Sanitasi', 'slug' => 'air-bersih-sanitasi', 'ikon' => 'waves', 'prioritas_bawaan' => PrioritasLaporan::TINGGI->value, 'deskripsi' => 'Kebocoran pipa PAMSIMAS, sumur umum, atau sarana sanitasi warga.'],
            ['nama' => 'Fasilitas Umum Desa', 'slug' => 'fasilitas-umum', 'ikon' => 'building-2', 'prioritas_bawaan' => PrioritasLaporan::RENDAH->value, 'deskripsi' => 'Kerusakan balai warga, posyandu, pos ronda, atau taman desa.'],
            ['nama' => 'Keamanan & Ketertiban', 'slug' => 'keamanan-ketertiban', 'ikon' => 'shield-alert', 'prioritas_bawaan' => PrioritasLaporan::TINGGI->value, 'deskripsi' => 'Gangguan ketertiban umum, rawan lalu lintas, atau keluhan siskamling.'],
            ['nama' => 'Bencana & Pohon Tumbang', 'slug' => 'bencana-lingkungan', 'ikon' => 'cloud-lightning', 'prioritas_bawaan' => PrioritasLaporan::TINGGI->value, 'deskripsi' => 'Tanah longsor ringan, pohon tumbang, atau dampak cuaca ekstrem.'],
            ['nama' => 'Jaringan & Telekomunikasi', 'slug' => 'jaringan-telekomunikasi', 'ikon' => 'wifi', 'prioritas_bawaan' => PrioritasLaporan::SEDANG->value, 'deskripsi' => 'Kabel menjuntai berbahaya atau gangguan jaringan internet fasilitas desa.'],
            ['nama' => 'Layanan Sosial & Warga', 'slug' => 'layanan-sosial-warga', 'ikon' => 'heart-handshake', 'prioritas_bawaan' => PrioritasLaporan::TINGGI->value, 'deskripsi' => 'Laporan kebutuhan pendampingan sosial, lansia terlantar, atau bantuan darurat.'],
        ];

        foreach ($items as $item) {
            KategoriLaporan::query()->firstOrCreate(['slug' => $item['slug']], $item + ['aktif' => true]);
        }
    }
}
