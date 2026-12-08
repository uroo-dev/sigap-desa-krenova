<?php

namespace Database\Seeders;

use App\Models\PotensiDesa;
use Illuminate\Database\Seeder;

class PotensiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Embong Wisata Puncak Hijau',
                'tipe' => 'wisata',
                'deskripsi' => 'Kawasan wisata alam dan panorama persawahan terasering desa.',
                'latitude' => -7.148900,
                'longitude' => 110.138500,
                'kontak' => '081200010001',
                'aktif' => true,
            ],
            [
                'nama' => 'Sentra Batik & Kerajinan Bambu',
                'tipe' => 'umkm',
                'deskripsi' => 'Pelaku UMKM lokal penghasil kerajinan anyaman bambu dan batik tulis.',
                'latitude' => -7.152100,
                'longitude' => 110.142200,
                'kontak' => '081200010002',
                'aktif' => true,
            ],
            [
                'nama' => 'Taman Edukasi Agrowisata Kopi',
                'tipe' => 'pertanian',
                'deskripsi' => 'Kebun kopi rakyat sekaligus wisata edukasi pengolahan pascapanen.',
                'latitude' => -7.154200,
                'longitude' => 110.136900,
                'kontak' => '081200010003',
                'aktif' => true,
            ],
            [
                'nama' => 'Sanggar Seni Kuda Lumping & Karawitan',
                'tipe' => 'budaya',
                'deskripsi' => 'Pelestarian kesenian tradisional Jawa dan gamelan pemuda desa.',
                'latitude' => -7.149600,
                'longitude' => 110.141900,
                'kontak' => '081200010004',
                'aktif' => true,
            ],
            [
                'nama' => 'Sentra Keripik Singkong & Olahan Pangan',
                'tipe' => 'umkm',
                'deskripsi' => 'Kelompok usaha wanita tani pengolah hasil singkong dan pisang khas desa.',
                'latitude' => -7.150800,
                'longitude' => 110.144500,
                'kontak' => '081200010005',
                'aktif' => true,
            ],
            [
                'nama' => 'Lumbung Padi Organik Sidomulyo',
                'tipe' => 'pertanian',
                'deskripsi' => 'Kawasan sawah irigasi teknis penghasil beras organik varietas lokal.',
                'latitude' => -7.147400,
                'longitude' => 110.140800,
                'kontak' => '081200010006',
                'aktif' => true,
            ],
            [
                'nama' => 'Kampung Wisata Kuliner Pasar Sore',
                'tipe' => 'wisata',
                'deskripsi' => 'Destinasi kuliner sore menyajikan jajanan tradisional dan kopi lokal.',
                'latitude' => -7.151600,
                'longitude' => 110.137800,
                'kontak' => '081200010007',
                'aktif' => true,
            ],
            [
                'nama' => 'Workshop Ukir Kayu & Mebel Rakyat',
                'tipe' => 'umkm',
                'deskripsi' => 'Perajin furnitur kayu jati dan mahoni berkualitas ekspor.',
                'latitude' => -7.153400,
                'longitude' => 110.140400,
                'kontak' => '081200010008',
                'aktif' => true,
            ],
            [
                'nama' => 'Kebun Sayur Hidroponik Karang Taruna',
                'tipe' => 'pertanian',
                'deskripsi' => 'Budidaya sayuran segar bebas pestisida yang dikelola pemuda desa.',
                'latitude' => -7.148300,
                'longitude' => 110.143600,
                'kontak' => '081200010009',
                'aktif' => true,
            ],
            [
                'nama' => 'Pendopo Adat & Galeri Pusaka Desa',
                'tipe' => 'budaya',
                'deskripsi' => 'Pusat tradisi bersih desa, kirab budaya, dan pameran sejarah lokal.',
                'latitude' => -7.152600,
                'longitude' => 110.139100,
                'kontak' => '081200010010',
                'aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            PotensiDesa::query()->firstOrCreate(['nama' => $item['nama']], $item);
        }
    }
}
