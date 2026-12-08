<?php

namespace Database\Seeders;

use App\Enums\JabatanAparatur;
use App\Models\AparaturDesa;
use App\Models\StrukturJabatan;
use Illuminate\Database\Seeder;

class StrukturJabatanSeeder extends Seeder
{
    public function run(): void
    {
        $kades = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KEPALA_DESA->value],
            [
                'nama' => 'Kepala Desa',
                'bagian' => 'pimpinan',
                'parent_id' => null,
                'urutan' => 1,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pimpinan Pemerintah Desa',
            ]
        );

        $sekdes = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::SEKRETARIS_DESA->value],
            [
                'nama' => 'Sekretaris Desa',
                'bagian' => 'sekretariat',
                'parent_id' => $kades->id,
                'urutan' => 2,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Koordinator Sekretariat Desa (Unsur Staf)',
            ]
        );

        $kaurTu = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KAUR_TU_UMUM->value],
            [
                'nama' => 'Kaur TU & Umum',
                'bagian' => 'sekretariat',
                'parent_id' => $sekdes->id,
                'urutan' => 3,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Tata Usaha, Persuratan & Aset Desa',
            ]
        );

        $kaurKeuangan = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KAUR_KEUANGAN->value],
            [
                'nama' => 'Kaur Keuangan',
                'bagian' => 'sekretariat',
                'parent_id' => $sekdes->id,
                'urutan' => 4,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pengelolaan APBDes & Penatausahaan Keuangan',
            ]
        );

        $kaurPerencanaan = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KAUR_PERENCANAAN->value],
            [
                'nama' => 'Kaur Perencanaan',
                'bagian' => 'sekretariat',
                'parent_id' => $sekdes->id,
                'urutan' => 5,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Penyusunan RPJMDes, RKPDes & Evaluasi Program',
            ]
        );

        $kasiPem = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KASI_PEMERINTAHAN->value],
            [
                'nama' => 'Kasi Pemerintahan',
                'bagian' => 'teknis',
                'parent_id' => $kades->id,
                'urutan' => 6,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pemerintahan Umum, Kependudukan & Trantib',
            ]
        );

        $kasiKesra = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KASI_KESEJAHTERAAN->value],
            [
                'nama' => 'Kasi Kesra',
                'bagian' => 'teknis',
                'parent_id' => $kades->id,
                'urutan' => 7,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Kesejahteraan Rakyat, Pemberdayaan & Pembangunan',
            ]
        );

        $kasiPelayanan = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KASI_PELAYANAN->value],
            [
                'nama' => 'Kasi Pelayanan',
                'bagian' => 'teknis',
                'parent_id' => $kades->id,
                'urutan' => 8,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pelayanan Masyarakat & Pengaduan Warga',
            ]
        );

        $kadus = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KEPALA_DUSUN->value],
            [
                'nama' => 'Kepala Dusun',
                'bagian' => 'kewilayahan',
                'parent_id' => $kades->id,
                'urutan' => 9,
                'wajib_wilayah' => true,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pelaksana Kewilayahan Tingkat Dusun',
            ]
        );

        $rw = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KETUA_RW->value],
            [
                'nama' => 'Ketua RW',
                'bagian' => 'kewilayahan',
                'parent_id' => $kadus->id,
                'urutan' => 10,
                'wajib_wilayah' => true,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pengurus Rukun Warga',
            ]
        );

        $rt = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::KETUA_RT->value],
            [
                'nama' => 'Ketua RT',
                'bagian' => 'kewilayahan',
                'parent_id' => $rw->id,
                'urutan' => 11,
                'wajib_wilayah' => true,
                'tampil_di_bagan' => true,
                'aktif' => true,
                'keterangan' => 'Pengurus Rukun Tetangga',
            ]
        );

        $staf = StrukturJabatan::query()->firstOrCreate(
            ['kode' => JabatanAparatur::STAF->value],
            [
                'nama' => 'Staf Administrasi',
                'bagian' => 'tambahan',
                'parent_id' => $sekdes->id,
                'urutan' => 12,
                'wajib_wilayah' => false,
                'tampil_di_bagan' => false,
                'aktif' => true,
                'keterangan' => 'Staf Pendukung Administrasi & Operator Sistem',
            ]
        );

        $mapByKode = [
            JabatanAparatur::KEPALA_DESA->value => $kades->id,
            JabatanAparatur::SEKRETARIS_DESA->value => $sekdes->id,
            JabatanAparatur::KAUR_TU_UMUM->value => $kaurTu->id,
            JabatanAparatur::KAUR_UMUM_PERENCANAAN->value => $kaurTu->id,
            JabatanAparatur::KAUR_KEUANGAN->value => $kaurKeuangan->id,
            JabatanAparatur::KAUR_PERENCANAAN->value => $kaurPerencanaan->id,
            JabatanAparatur::KASI_PEMERINTAHAN->value => $kasiPem->id,
            JabatanAparatur::KASI_KESEJAHTERAAN->value => $kasiKesra->id,
            JabatanAparatur::KASI_PELAYANAN->value => $kasiPelayanan->id,
            JabatanAparatur::KEPALA_DUSUN->value => $kadus->id,
            JabatanAparatur::KETUA_RW->value => $rw->id,
            JabatanAparatur::KETUA_RT->value => $rt->id,
            JabatanAparatur::STAF->value => $staf->id,
        ];

        AparaturDesa::query()
            ->whereNull('struktur_jabatan_id')
            ->get()
            ->each(function (AparaturDesa $row) use ($mapByKode): void {
                $kode = $row->jabatan instanceof JabatanAparatur
                    ? $row->jabatan->value
                    : (string) $row->jabatan;

                if (isset($mapByKode[$kode])) {
                    $row->update(['struktur_jabatan_id' => $mapByKode[$kode]]);
                }
            });
    }
}
