<?php

namespace Database\Seeders;

use App\Enums\JabatanAparatur;
use App\Models\AparaturDesa;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class AparaturDesaSeeder extends Seeder
{
    public function run(): void
    {
        $desa = Wilayah::where('tipe', 'desa')->first();
        $dusun = Wilayah::where('tipe', 'dusun')->orderBy('id')->first();
        $rw = Wilayah::where('tipe', 'rw')->orderBy('id')->first();
        $rt1 = Wilayah::where('kode', 'RT-01')->first() ?? Wilayah::where('tipe', 'rt')->orderBy('id')->first();
        $rt2 = Wilayah::where('kode', 'RT-02')->first() ?? Wilayah::where('tipe', 'rt')->orderBy('id')->skip(1)->first();

        $kades = AparaturDesa::query()->firstOrCreate(
            [
                'jabatan' => JabatanAparatur::KEPALA_DESA->value,
                'nama_lengkap' => 'H. Sudirman, S.Sos.',
            ],
            [
                'wilayah_id' => $desa?->id,
                'nip' => '197504122005011002',
                'no_hp' => '081234500101',
                'email' => 'kades@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2021-01-15',
                'masa_jabatan_selesai' => '2029-01-15',
                'status' => 'aktif',
                'keterangan' => 'Kepala Pemerintah Desa Contoh',
            ]
        );

        $sekdes = AparaturDesa::query()->firstOrCreate(
            [
                'jabatan' => JabatanAparatur::SEKRETARIS_DESA->value,
                'nama_lengkap' => 'Ahmad Fauzi, S.AP.',
            ],
            [
                'parent_id' => $kades->id,
                'wilayah_id' => $desa?->id,
                'nip' => '198408172010011014',
                'no_hp' => '081234500102',
                'email' => 'sekdes@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2020-03-01',
                'status' => 'aktif',
                'keterangan' => 'Koordinator Sekretariat Pemerintah Desa',
            ]
        );

        // Perbarui slot legacy kaur_umum_perencanaan milik Budi Santoso bila sudah pernah terseed sebelumnya
        AparaturDesa::query()
            ->where('jabatan', JabatanAparatur::KAUR_UMUM_PERENCANAAN->value)
            ->where('nama_lengkap', 'Budi Santoso, S.Kom.')
            ->update(['jabatan' => JabatanAparatur::KAUR_TU_UMUM->value]);

        // Cabang Sekretariat (di bawah Sekretaris Desa)
        $perangkatList = [
            [
                'jabatan' => JabatanAparatur::KAUR_TU_UMUM->value,
                'nama_lengkap' => 'Budi Santoso, S.Kom.',
                'parent_id' => $sekdes->id,
                'wilayah_id' => $desa?->id,
                'nip' => '199105202018031008',
                'no_hp' => '081234500104',
                'email' => 'kaur.umum@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2020-03-01',
                'keterangan' => 'Tata Usaha, Persuratan & Aset Desa',
            ],
            [
                'jabatan' => JabatanAparatur::KAUR_KEUANGAN->value,
                'nama_lengkap' => 'Siti Aminah, S.E.',
                'parent_id' => $sekdes->id,
                'wilayah_id' => $desa?->id,
                'nip' => '198902112015022003',
                'no_hp' => '081234500103',
                'email' => 'kaur.keuangan@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2020-03-01',
                'keterangan' => 'Pengelolaan APBDes & Penatausahaan Keuangan',
            ],
            [
                'jabatan' => JabatanAparatur::KAUR_PERENCANAAN->value,
                'nama_lengkap' => 'Rina Marlina, S.AP.',
                'parent_id' => $sekdes->id,
                'wilayah_id' => $desa?->id,
                'nip' => '199208142019032006',
                'no_hp' => '081234500108',
                'email' => 'kaur.perencanaan@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2021-03-01',
                'keterangan' => 'Penyusunan RPJMDes, RKPDes & Evaluasi',
            ],
            // Cabang Pelaksana Teknis (di bawah Kepala Desa)
            [
                'jabatan' => JabatanAparatur::KASI_PEMERINTAHAN->value,
                'nama_lengkap' => 'Hendra Wijaya, S.IP.',
                'parent_id' => $kades->id,
                'wilayah_id' => $desa?->id,
                'nip' => '198611032014021004',
                'no_hp' => '081234500105',
                'email' => 'kasi.pemerintahan@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2021-02-10',
                'keterangan' => 'Administrasi Kependudukan, Batas Wilayah & Trantib',
            ],
            [
                'jabatan' => JabatanAparatur::KASI_KESEJAHTERAAN->value,
                'nama_lengkap' => 'Ratna Sari, S.Pd.',
                'parent_id' => $kades->id,
                'wilayah_id' => $desa?->id,
                'nip' => '199007142019022005',
                'no_hp' => '081234500106',
                'email' => 'kasi.kesra@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2021-02-10',
                'keterangan' => 'Pemberdayaan Masyarakat, Pendidikan & Kesehatan',
            ],
            [
                'jabatan' => JabatanAparatur::KASI_PELAYANAN->value,
                'nama_lengkap' => 'Dedi Kurniawan',
                'parent_id' => $kades->id,
                'wilayah_id' => $desa?->id,
                'nip' => '198809252016041009',
                'no_hp' => '081234500107',
                'email' => 'kasi.pelayanan@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2021-02-10',
                'keterangan' => 'Pelayanan Terpadu Masyarakat & Pengaduan Warga',
            ],
        ];

        foreach ($perangkatList as $row) {
            AparaturDesa::query()->firstOrCreate(
                [
                    'jabatan' => $row['jabatan'],
                    'nama_lengkap' => $row['nama_lengkap'],
                ],
                array_merge($row, ['status' => 'aktif'])
            );
        }

        // Cabang Pelaksana Kewilayahan (Kadus -> RW -> RT)
        $kadus = AparaturDesa::query()->firstOrCreate(
            [
                'jabatan' => JabatanAparatur::KEPALA_DUSUN->value,
                'nama_lengkap' => 'Slamet Riyadi',
            ],
            [
                'parent_id' => $kades->id,
                'wilayah_id' => $dusun?->id,
                'no_hp' => '081234500201',
                'email' => 'kadus.krajan@desacontoh.desa.id',
                'masa_jabatan_mulai' => '2021-04-01',
                'status' => 'aktif',
                'keterangan' => 'Kepala Dusun Krajan',
            ]
        );

        $ketuaRw = AparaturDesa::query()->firstOrCreate(
            [
                'jabatan' => JabatanAparatur::KETUA_RW->value,
                'nama_lengkap' => 'H. Suwarno',
            ],
            [
                'parent_id' => $kadus->id,
                'wilayah_id' => $rw?->id,
                'no_hp' => '081234500202',
                'masa_jabatan_mulai' => '2022-01-01',
                'masa_jabatan_selesai' => '2027-01-01',
                'status' => 'aktif',
                'keterangan' => 'Ketua RW 01 Dusun Krajan',
            ]
        );

        AparaturDesa::query()->firstOrCreate(
            [
                'jabatan' => JabatanAparatur::KETUA_RT->value,
                'nama_lengkap' => 'Bambang Hermanto',
            ],
            [
                'parent_id' => $ketuaRw->id,
                'wilayah_id' => $rt1?->id,
                'no_hp' => '081234500203',
                'masa_jabatan_mulai' => '2022-01-01',
                'masa_jabatan_selesai' => '2027-01-01',
                'status' => 'aktif',
                'keterangan' => 'Ketua RT 01 / RW 01',
            ]
        );

        AparaturDesa::query()->firstOrCreate(
            [
                'jabatan' => JabatanAparatur::KETUA_RT->value,
                'nama_lengkap' => 'Agus Setiawan',
            ],
            [
                'parent_id' => $ketuaRw->id,
                'wilayah_id' => $rt2?->id,
                'no_hp' => '081234500204',
                'masa_jabatan_mulai' => '2022-01-01',
                'masa_jabatan_selesai' => '2027-01-01',
                'status' => 'aktif',
                'keterangan' => 'Ketua RT 02 / RW 01',
            ]
        );
    }
}
