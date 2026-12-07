<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

class PengaturanSeeder extends Seeder
{
    public function run(): void
    {
        // TODO: Lengkapi logo, kop_surat, dan koordinat spesifik desa sesuai profil instansi nyata.
        $defaults = [
            ['key' => 'nama_desa', 'value' => 'Desa Contoh', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'kode_desa', 'value' => 'DS-CONTOH', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'kecamatan', 'value' => 'Kecamatan Contoh', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'kabupaten', 'value' => 'Kabupaten Contoh', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'provinsi', 'value' => 'Jawa Tengah', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'kode_pos', 'value' => '50000', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'email_desa', 'value' => 'pemdes@desacontoh.desa.id', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'telepon_desa', 'value' => '(0291) 000000', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'alamat_kantor', 'value' => 'Jl. Balai Desa No. 1, Desa Contoh', 'type' => 'text', 'group' => 'identitas'],
            ['key' => 'koordinat_lat', 'value' => '-7.150975', 'type' => 'text', 'group' => 'peta'],
            ['key' => 'koordinat_lng', 'value' => '110.140259', 'type' => 'text', 'group' => 'peta'],
            ['key' => 'zoom_default', 'value' => '14', 'type' => 'text', 'group' => 'peta'],
            ['key' => 'map_provider', 'value' => 'osm', 'type' => 'text', 'group' => 'peta'],
            ['key' => 'logo', 'value' => null, 'type' => 'file', 'group' => 'media'],
            [
                'key' => 'kop_surat_html',
                'value' => '<div style="text-align: center;"><p style="margin:0;"><strong>PEMERINTAH KABUPATEN CONTOH</strong></p><p style="margin:0;"><strong>KECAMATAN CONTOH</strong></p><p style="margin:2px 0; font-size:14pt;"><strong>KANTOR KEPALA DESA CONTOH</strong></p><p style="margin:0; font-size:9pt;">Jl. Balai Desa No. 1, Desa Contoh · Kode Pos 50000 · Telp. (0291) 000000 · Email: pemdes@desacontoh.desa.id</p></div>',
                'type' => 'text',
                'group' => 'surat',
            ],
        ];

        foreach ($defaults as $item) {
            Pengaturan::query()->firstOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'type' => $item['type'],
                    'group' => $item['group'],
                ]
            );
        }
    }
}
