<?php

namespace Database\Seeders;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RtTestSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PengaturanSeeder::class,
            WilayahSeeder::class,
            KategoriLaporanSeeder::class,
            JenisSuratSeeder::class,
        ]);

        $rw = Wilayah::query()->where('kode', 'RW-01')->first();
        $rt01 = Wilayah::query()->firstOrCreate(['kode' => 'RT-01'], ['parent_id' => $rw?->id, 'tipe' => 'rt', 'nama' => 'RT 01']);
        $rt02 = Wilayah::query()->firstOrCreate(['kode' => 'RT-02'], ['parent_id' => $rw?->id, 'tipe' => 'rt', 'nama' => 'RT 02']);
        $rt03 = Wilayah::query()->firstOrCreate(['kode' => 'RT-03'], ['parent_id' => $rw?->id, 'tipe' => 'rt', 'nama' => 'RT 03']);
        $rts = [$rt01, $rt02, $rt03];

        $katJalan = KategoriLaporan::query()->firstOrCreate(
            ['slug' => 'jalan-rusak'],
            ['nama' => 'Jalan Rusak', 'ikon' => 'road', 'deskripsi' => 'Kerusakan jalan lingkungan.', 'aktif' => true]
        );
        $katLampu = KategoriLaporan::query()->where('slug', 'penerangan-jalan')->first() ?? $katJalan;
        $katDrainase = KategoriLaporan::query()->where('slug', 'drainase-banjir')->first() ?? $katJalan;

        // 3 akun Ketua RT (rt1@sigap.test, rt2@sigap.test, rt3@sigap.test)
        $rtUsers = [];
        foreach ($rts as $idx => $rt) {
            $num = $idx + 1;
            $u = User::query()->firstOrCreate(
                ['email' => "rt{$num}@sigap.test"],
                [
                    'name' => "Ketua {$rt->nama}",
                    'password' => Hash::make('password'),
                    'rt_id' => $rt->id,
                    'no_hp' => '08123450000'.$num,
                    'is_active' => true,
                ]
            );
            $u->forceFill(['rt_id' => $rt->id, 'is_active' => true])->save();
            if (! $u->hasVerifiedEmail()) {
                $u->markEmailAsVerified();
            }
            $u->syncRoles([RoleName::KETUA_RT->value]);
            $rtUsers[$num] = $u;
        }

        // 3 warga user pemohon dummy (1 per RT)
        $wargaUsers = [];
        foreach ($rts as $idx => $rt) {
            $num = $idx + 1;
            $wu = User::query()->firstOrCreate(
                ['email' => "warga.rt{$num}@sigap.test"],
                [
                    'name' => "Warga Simulasi {$rt->nama}",
                    'password' => Hash::make('password'),
                    'rt_id' => $rt->id,
                    'no_hp' => '08139990000'.$num,
                    'is_active' => true,
                ]
            );
            $wu->forceFill(['rt_id' => $rt->id, 'is_active' => true])->save();
            if (! $wu->hasVerifiedEmail()) {
                $wu->markEmailAsVerified();
            }
            $wu->syncRoles([RoleName::MASYARAKAT->value]);
            $wargaUsers[$num] = $wu;
        }

        // 8 warga tersebar di 3 RT (3 di RT1, 3 di RT2, 2 di RT3)
        $wargaPayloads = [
            ['3301010101910001', '3301010101200101', 'Slamet Riyadi', 'L', '1991-01-01', 1, true],
            ['3301014202930002', '3301010101200101', 'Siti Aminah', 'P', '1993-02-02', 1, false],
            ['3301010505880003', '3301010101200102', 'Agus Salim', 'L', '1988-05-05', 1, false],
            ['3301010606900004', '3301010102200201', 'Bambang Pamungkas', 'L', '1990-06-06', 2, true],
            ['3301014707950005', '3301010102200201', 'Rina Wati', 'P', '1995-07-07', 2, false],
            ['3301010808850006', '3301010102200202', 'Dedi Kurniawan', 'L', '1985-08-08', 2, false],
            ['3301010909890007', '3301010103200301', 'Eko Prasetyo', 'L', '1989-09-09', 3, true],
            ['3301015010940008', '3301010103200301', 'Dewi Lestari', 'P', '1994-10-10', 3, false],
        ];

        $wargasByRt = [];
        foreach ($wargaPayloads as [$nik, $noKk, $nama, $jk, $tglLahir, $rtIndex, $linkUser]) {
            $rtModel = $rts[$rtIndex - 1];
            $kk = Keluarga::query()->firstOrCreate(
                ['no_kk_hash' => hash('sha256', $noKk)],
                [
                    'no_kk' => $noKk,
                    'rt_id' => $rtModel->id,
                    'alamat' => "Dusun Krajan {$rtModel->nama}",
                ]
            );

            $warga = Warga::query()->firstOrCreate(
                ['nik_hash' => hash('sha256', $nik)],
                [
                    'keluarga_id' => $kk->id,
                    'rt_id' => $rtModel->id,
                    'user_id' => $linkUser ? $wargaUsers[$rtIndex]->id : null,
                    'nik' => $nik,
                    'nama_lengkap' => $nama,
                    'jenis_kelamin' => $jk,
                    'tempat_lahir' => 'Semarang',
                    'tanggal_lahir' => $tglLahir,
                    'agama' => 'Islam',
                    'pekerjaan' => 'Wiraswasta',
                    'status_keluarga' => $linkUser ? 'kepala_keluarga' : 'lainnya',
                    'alamat' => "Dusun Krajan {$rtModel->nama}",
                    'status_kependudukan' => 'aktif',
                ]
            );

            $wargasByRt[$rtIndex][] = $warga;
        }

        // 6 laporan status BARU (2 per RT)
        $baruDefs = [
            ['LAP-RT-BARU-001', 1, $katJalan->id, 'Lampu Jalan Mati Blok A RT 01', -7.1502, 110.1398],
            ['LAP-RT-BARU-002', 1, $katDrainase->id, 'Saluran Air Tersumbat Gang Mawar RT 01', -7.1507, 110.1404],
            ['LAP-RT-BARU-003', 2, $katJalan->id, 'Jalan Setapak Berlubang RT 02', -7.1514, 110.1411],
            ['LAP-RT-BARU-004', 2, $katLampu->id, 'Tiang Penerangan Miring RT 02', -7.1518, 110.1415],
            ['LAP-RT-BARU-005', 3, $katDrainase->id, 'Got Penuh Sampah Depan Mushola RT 03', -7.1523, 110.1422],
            ['LAP-RT-BARU-006', 3, $katJalan->id, 'Aspal Terkelupas Pertigaan RT 03', -7.1529, 110.1428],
        ];

        foreach ($baruDefs as [$nomor, $rtIdx, $katId, $judul, $lat, $lng]) {
            Laporan::query()->firstOrCreate(
                ['nomor_laporan' => $nomor],
                [
                    'user_id' => $wargaUsers[$rtIdx]->id,
                    'kategori_id' => $katId,
                    'rt_id' => $rts[$rtIdx - 1]->id,
                    'judul' => $judul,
                    'deskripsi' => "Laporan warga {$judul} yang membutuhkan verifikasi lapangan Ketua RT.",
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'alamat_lokasi' => "Lingkungan {$rts[$rtIdx - 1]->nama}",
                    'prioritas' => 'sedang',
                    'status' => LaporanStatus::BARU,
                ]
            );
        }

        // 3 laporan status DIVERIFIKASI_RT (jalur mandiri, 1 per RT)
        foreach ($rts as $idx => $rt) {
            $num = $idx + 1;
            Laporan::query()->firstOrCreate(
                ['nomor_laporan' => "LAP-RT-VER-00{$num}"],
                [
                    'user_id' => $wargaUsers[$num]->id,
                    'kategori_id' => $katJalan->id,
                    'rt_id' => $rt->id,
                    'judul' => "Kerja Bakti Pembersihan Selokan {$rt->nama}",
                    'deskripsi' => 'Sudah dicek di lokasi, cukup ditangani swadaya warga RT.',
                    'latitude' => -7.1505 - ($idx * 0.001),
                    'longitude' => 110.1401 + ($idx * 0.001),
                    'alamat_lokasi' => $rt->nama,
                    'prioritas' => 'rendah',
                    'status' => LaporanStatus::DIVERIFIKASI_RT,
                    'jalur_penanganan' => 'mandiri',
                    'catatan_rt' => 'Diverifikasi RT untuk penanganan mandiri akhir pekan.',
                ]
            );
        }

        // 2 laporan status DALAM_PROSES
        foreach ([1, 2] as $idx) {
            $rt = $rts[$idx - 1];
            Laporan::query()->firstOrCreate(
                ['nomor_laporan' => "LAP-RT-PRO-00{$idx}"],
                [
                    'user_id' => $wargaUsers[$idx]->id,
                    'kategori_id' => $katLampu->id,
                    'rt_id' => $rt->id,
                    'judul' => "Perbaikan Penerangan Gang {$rt->nama}",
                    'deskripsi' => 'Penggantian bohlam dan MCB tiang penerangan gang.',
                    'latitude' => -7.1511 - ($idx * 0.001),
                    'longitude' => 110.1408 + ($idx * 0.001),
                    'alamat_lokasi' => $rt->nama,
                    'prioritas' => 'tinggi',
                    'status' => LaporanStatus::DALAM_PROSES,
                    'jalur_penanganan' => 'mandiri',
                    'catatan_rt' => 'Sedang dikerjakan bersama karang taruna RT.',
                ]
            );
        }

        // 1 laporan status DITINJAU_ULANG & 1 SELESAI_RT untuk menu Peninjauan & Riwayat RT1
        Laporan::query()->firstOrCreate(
            ['nomor_laporan' => 'LAP-RT-TINJAU-001'],
            [
                'user_id' => $wargaUsers[1]->id,
                'kategori_id' => $katDrainase->id,
                'rt_id' => $rt01->id,
                'judul' => 'Drainase Depan Balai RT 01 Mampet',
                'deskripsi' => 'Laporan ini sebelumnya ditolak, warga mengajukan peninjauan ulang dengan foto baru.',
                'latitude' => -7.1509,
                'longitude' => 110.1406,
                'alamat_lokasi' => 'Depan Balai RT 01',
                'prioritas' => 'tinggi',
                'status' => LaporanStatus::DITINJAU_ULANG,
                'alasan_peninjauan' => 'Genangan air masuk ke teras rumah saat hujan lebat.',
                'catatan_rt' => 'Ditolak awal karena foto kurang jelas.',
            ]
        );

        Laporan::query()->firstOrCreate(
            ['nomor_laporan' => 'LAP-RT-SELESAI-001'],
            [
                'user_id' => $wargaUsers[1]->id,
                'kategori_id' => $katJalan->id,
                'rt_id' => $rt01->id,
                'judul' => 'Tambal Lubang Jalan Masjid RT 01',
                'deskripsi' => 'Tambal jalan swadaya warga telah tuntas dikerjakan.',
                'latitude' => -7.1503,
                'longitude' => 110.1402,
                'alamat_lokasi' => 'Jalan Masjid RT 01',
                'prioritas' => 'sedang',
                'status' => LaporanStatus::SELESAI_RT,
                'jalur_penanganan' => 'mandiri',
                'catatan_rt' => 'Selesai dikerjakan gotong royong RT 01.',
                'catatan_penyelesaian' => 'Aspal dingin terpasang rata sepanjang 4 meter.',
            ]
        );

        // 4 surat status DIAJUKAN (dari warga, siap review RT)
        $jenisSurat = JenisSurat::query()->orderBy('id')->first();
        if ($jenisSurat) {
            $suratTargets = [1, 1, 2, 3];
            foreach ($suratTargets as $k => $rtIdx) {
                $seq = $k + 1;
                $warga = $wargasByRt[$rtIdx][0];
                $tglPengajuan = now()->startOfDay()->subDays($seq)->setTime(9, 0);

                Surat::query()->firstOrCreate(
                    [
                        'user_id' => $wargaUsers[$rtIdx]->id,
                        'rt_id' => $rts[$rtIdx - 1]->id,
                        'jenis_surat_id' => $jenisSurat->id,
                        'tanggal_pengajuan' => $tglPengajuan,
                    ],
                    [
                        'status' => SuratStatus::DIAJUKAN->value,
                        'data_isian' => [
                            'nik_pemohon' => $warga->nik,
                            'nama_pemohon' => $warga->nama_lengkap,
                            'keperluan' => "Pengajuan surat administrasi #{$seq} di {$rts[$rtIdx - 1]->nama}",
                        ],
                    ]
                );
            }
        }

        // 2 notifikasi per RT
        foreach ($rtUsers as $num => $rtUser) {
            if (Notifikasi::query()->where('user_id', $rtUser->id)->count() < 2) {
                Notifikasi::query()->firstOrCreate([
                    'user_id' => $rtUser->id,
                    'judul' => "Laporan Baru di RT 0{$num}",
                ], [
                    'pesan' => 'Terdapat 2 laporan warga baru yang menunggu verifikasi lapangan.',
                    'tipe' => 'info',
                    'url' => route('rt.laporan.index'),
                ]);

                Notifikasi::query()->firstOrCreate([
                    'user_id' => $rtUser->id,
                    'judul' => "Permohonan Surat Warga RT 0{$num}",
                ], [
                    'pesan' => 'Ada pengajuan surat baru yang menunggu verifikasi pengantar RT.',
                    'tipe' => 'warning',
                    'url' => route('rt.surat.index'),
                ]);
            }
        }
    }
}
