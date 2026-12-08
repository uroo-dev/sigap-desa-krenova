<?php

namespace Database\Seeders;

use App\Enums\JabatanAparatur;
use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\AparaturDesa;
use App\Models\FasilitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\LaporanPendukung;
use App\Models\LaporanProgress;
use App\Models\MutasiWarga;
use App\Models\Notifikasi;
use App\Models\PengumumanDesa;
use App\Models\Surat;
use App\Models\SuratVerifikasi;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Services\SuratService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder data dummy lengkap (masing-masing 10 entri per domain) untuk demo, presentasi,
 * dan pengujian lingkungan lokal tanpa memengaruhi fixture unit/feature test PHPUnit.
 */
class DummyDataSeeder extends Seeder
{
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
            PotensiSeeder::class,
            StrukturJabatanSeeder::class,
            AparaturDesaSeeder::class,
        ]);

        $admin = User::query()->where('email', 'admin@sigap.test')->first();
        $kades = User::query()->firstOrCreate(
            ['email' => 'kades@sigap.test'],
            [
                'name' => 'H. Ahmad Subandi (Kepala Desa)',
                'password' => Hash::make('password'),
                'no_hp' => '081234000001',
                'is_active' => true,
            ]
        );
        if (! $kades->hasVerifiedEmail()) {
            $kades->markEmailAsVerified();
            }
        $kades->syncRoles([RoleName::KEPALA_DESA->value]);

        [$rts, $dusuns, $rws] = $this->seedWilayahLengkap($kades);
        $this->seedAparaturTambahan($rts, $dusuns, $rws);
        $wargaUsers = $this->seedDummyUsers($rts);
        $wargas = $this->seedKeluargaDanWarga($rts, $wargaUsers);
        $this->seedFasilitasTambahan($rts);
        $this->seedPengumumanDummy($kades, $rts);
        $laporanList = $this->seedLaporanDanAktivitas($rts, $wargaUsers, $kades);
        $this->seedSuratDanVerifikasi($rts, $wargaUsers);
        $this->seedMutasiWarga($rts, $admin);
        $this->seedNotifikasiDummy($admin, $kades, $rts, $wargaUsers, $laporanList);
        $this->call(StrukturJabatanSeeder::class);
    }

    /**
     * @return array{0: array<int, Wilayah>, 1: array<int, Wilayah>, 2: array<int, Wilayah>}
     */
    private function seedWilayahLengkap(?User $kades): array
    {
        $desa = Wilayah::query()->firstOrCreate(
            ['kode' => 'DS-CONTOH'],
            ['tipe' => 'desa', 'nama' => 'Desa Contoh']
        );

        if (blank($desa->geojson)) {
            $desa->update([
                'geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [[[110.135, -7.146], [110.148, -7.146], [110.148, -7.156], [110.135, -7.156], [110.135, -7.146]]],
                ],
                'luas_ha' => 425.50,
                'nama_ketua' => $kades?->name ?? 'H. Sudirman, S.Sos.',
                'keterangan' => 'Wilayah administratif Desa Contoh terdiri atas 3 Dusun, 4 RW, dan 10 RT.',
            ]);
            }

        $dusunDefs = [
            1 => ['kode' => 'DSN-01', 'nama' => 'Dusun Krajan', 'luas' => 165.20, 'ketua' => 'Slamet Riyadi'],
            2 => ['kode' => 'DSN-02', 'nama' => 'Dusun Sidomulyo', 'luas' => 140.80, 'ketua' => 'Supriyanto'],
            3 => ['kode' => 'DSN-03', 'nama' => 'Dusun Ngemplak', 'luas' => 119.50, 'ketua' => 'Hartono'],
        ];

        $dusuns = [];
        foreach ($dusunDefs as $idx => $def) {
            $dusun = Wilayah::query()->firstOrCreate(
                ['kode' => $def['kode']],
                ['parent_id' => $desa->id, 'tipe' => 'dusun', 'nama' => $def['nama']]
            );
            $dusun->fill([
                'parent_id' => $dusun->parent_id ?: $desa->id,
                'luas_ha' => $dusun->luas_ha ?? $def['luas'],
                'nama_ketua' => $dusun->nama_ketua ?: $def['ketua'],
            ])->save();
            $dusuns[$idx] = $dusun;
            }

        $rwDefs = [
            1 => ['kode' => 'RW-01', 'nama' => 'RW 01', 'dusun' => 1, 'ketua' => 'H. Suwarno', 'luas' => 88.40],
            2 => ['kode' => 'RW-02', 'nama' => 'RW 02', 'dusun' => 1, 'ketua' => 'Mulyono', 'luas' => 76.80],
            3 => ['kode' => 'RW-03', 'nama' => 'RW 03', 'dusun' => 2, 'ketua' => 'Suharto', 'luas' => 140.80],
            4 => ['kode' => 'RW-04', 'nama' => 'RW 04', 'dusun' => 3, 'ketua' => 'Karjono', 'luas' => 119.50],
        ];

        $rws = [];
        foreach ($rwDefs as $idx => $def) {
            $dusun = $dusuns[$def['dusun']];
            $rw = Wilayah::query()->firstOrCreate(
                ['kode' => $def['kode']],
                ['parent_id' => $dusun->id, 'dusun_id' => $dusun->id, 'tipe' => 'rw', 'nama' => $def['nama']]
            );
            $rw->fill([
                'parent_id' => $rw->parent_id ?: $dusun->id,
                'dusun_id' => $rw->dusun_id ?: $dusun->id,
                'luas_ha' => $rw->luas_ha ?? $def['luas'],
                'nama_ketua' => $rw->nama_ketua ?: $def['ketua'],
            ])->save();
            $rws[$idx] = $rw;
            }

        // 10 RT rapi tersusun petak berdampingan (RT-01 s.d. RT-10)
        $rtDefs = [
            1 => ['rw' => 1, 'dusun' => 1, 'ketua' => 'Bambang Hermanto', 'luas' => 28.50, 'box' => [110.138, -7.149, 110.141, -7.152]],
            2 => ['rw' => 1, 'dusun' => 1, 'ketua' => 'Agus Setiawan', 'luas' => 30.20, 'box' => [110.141, -7.149, 110.144, -7.152]],
            3 => ['rw' => 1, 'dusun' => 1, 'ketua' => 'Taufik Hidayat', 'luas' => 29.70, 'box' => [110.144, -7.149, 110.147, -7.152]],
            4 => ['rw' => 2, 'dusun' => 1, 'ketua' => 'Wahyu Nugroho', 'luas' => 38.40, 'box' => [110.135, -7.149, 110.138, -7.152]],
            5 => ['rw' => 2, 'dusun' => 1, 'ketua' => 'Suyanto', 'luas' => 38.40, 'box' => [110.135, -7.146, 110.138, -7.149]],
            6 => ['rw' => 3, 'dusun' => 2, 'ketua' => 'Purwanto', 'luas' => 46.80, 'box' => [110.138, -7.146, 110.141, -7.149]],
            7 => ['rw' => 3, 'dusun' => 2, 'ketua' => 'Subagyo', 'luas' => 47.00, 'box' => [110.141, -7.146, 110.144, -7.149]],
            8 => ['rw' => 3, 'dusun' => 2, 'ketua' => 'Gunawan', 'luas' => 47.00, 'box' => [110.144, -7.146, 110.147, -7.149]],
            9 => ['rw' => 4, 'dusun' => 3, 'ketua' => 'Joko Susilo', 'luas' => 59.50, 'box' => [110.138, -7.152, 110.141, -7.155]],
            10 => ['rw' => 4, 'dusun' => 3, 'ketua' => 'Kurniawan Adi', 'luas' => 60.00, 'box' => [110.141, -7.152, 110.144, -7.155]],
        ];

        $rts = [];
        foreach ($rtDefs as $num => $def) {
            $kode = sprintf('RT-%02d', $num);
            $nama = sprintf('RT %02d', $num);
            [$minLng, $maxLat, $maxLng, $minLat] = $def['box'];
            $rw = $rws[$def['rw']];
            $dusun = $dusuns[$def['dusun']];

            $rt = Wilayah::query()->firstOrCreate(
                ['kode' => $kode],
                [
                    'parent_id' => $rw->id,
                    'dusun_id' => $dusun->id,
                    'tipe' => 'rt',
                    'nama' => $nama,
                    'nama_ketua' => $def['ketua'],
                    'luas_ha' => $def['luas'],
                    'geojson' => [
                        'type' => 'Polygon',
                        'coordinates' => [[
                            [$minLng, $maxLat],
                            [$maxLng, $maxLat],
                            [$maxLng, $minLat],
                            [$minLng, $minLat],
                            [$minLng, $maxLat],
                        ]],
                    ],
                ]
            );

            $updates = [];
            if (! $rt->parent_id) {
                $updates['parent_id'] = $rw->id;
                }
            if (! $rt->dusun_id) {
                $updates['dusun_id'] = $dusun->id;
                }
            if (blank($rt->geojson)) {
                $updates['geojson'] = [
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [$minLng, $maxLat],
                        [$maxLng, $maxLat],
                        [$maxLng, $minLat],
                        [$minLng, $minLat],
                        [$minLng, $maxLat],
                    ]],
                ];
                }
            if (blank($rt->luas_ha)) {
                $updates['luas_ha'] = $def['luas'];
                }
            if (blank($rt->nama_ketua)) {
                $updates['nama_ketua'] = $def['ketua'];
                }
            if ($updates !== []) {
                $rt->update($updates);
                }

            $rts[$num] = $rt->fresh();
            }

        return [$rts, $dusuns, $rws];
        }

    /**
     * @param  array<int, Wilayah>  $rts
     * @param  array<int, Wilayah>  $dusuns
     * @param  array<int, Wilayah>  $rws
     */
    private function seedAparaturTambahan(array $rts, array $dusuns, array $rws): void
    {
        $kades = AparaturDesa::query()->where('jabatan', JabatanAparatur::KEPALA_DESA->value)->first();
        $kadus1 = AparaturDesa::query()->where('jabatan', JabatanAparatur::KEPALA_DUSUN->value)->first();
        $rw1 = AparaturDesa::query()->where('jabatan', JabatanAparatur::KETUA_RW->value)->first();

        $extra = [
            [
                'jabatan' => JabatanAparatur::KEPALA_DUSUN->value,
                'nama_lengkap' => 'Supriyanto',
                'parent_id' => $kades?->id,
                'wilayah_id' => $dusuns[2]->id,
                'no_hp' => '081234500210',
                'keterangan' => 'Kepala Dusun Sidomulyo',
            ],
            [
                'jabatan' => JabatanAparatur::KEPALA_DUSUN->value,
                'nama_lengkap' => 'Hartono',
                'parent_id' => $kades?->id,
                'wilayah_id' => $dusuns[3]->id,
                'no_hp' => '081234500214',
                'keterangan' => 'Kepala Dusun Ngemplak',
            ],
            [
                'jabatan' => JabatanAparatur::KETUA_RW->value,
                'nama_lengkap' => 'Suharto',
                'parent_id' => $kadus1?->id ?? $kades?->id,
                'wilayah_id' => $rws[3]->id,
                'no_hp' => '081234500211',
                'keterangan' => 'Ketua RW 03 Dusun Sidomulyo',
            ],
            [
                'jabatan' => JabatanAparatur::KETUA_RT->value,
                'nama_lengkap' => 'Taufik Hidayat',
                'parent_id' => $rw1?->id,
                'wilayah_id' => $rts[3]->id,
                'no_hp' => '081234500212',
                'keterangan' => 'Ketua RT 03 / RW 01',
            ],
            [
                'jabatan' => JabatanAparatur::KETUA_RT->value,
                'nama_lengkap' => 'Wahyu Nugroho',
                'parent_id' => $rw1?->id,
                'wilayah_id' => $rts[4]->id,
                'no_hp' => '081234500213',
                'keterangan' => 'Ketua RT 04 / RW 02',
            ],
        ];

        foreach ($extra as $row) {
            AparaturDesa::query()->firstOrCreate(
                ['jabatan' => $row['jabatan'], 'nama_lengkap' => $row['nama_lengkap']],
                $row + [
                    'masa_jabatan_mulai' => '2022-01-01',
                    'masa_jabatan_selesai' => '2027-01-01',
                    'status' => 'aktif',
                ]
            );
            }
        }

    /**
     * 10 akun warga dummy (warga.dummy01..10@sigap.test) tersebar merata di RT 01-10.
     *
     * @param  array<int, Wilayah>  $rts
     * @return array<int, User>
     */
    private function seedDummyUsers(array $rts): array
    {
        $names = [
            1 => 'Andi Wijaya',
            2 => 'Dewi Kartika',
            3 => 'Fajar Pratama',
            4 => 'Indah Permatasari',
            5 => 'Hendra Kusuma',
            6 => 'Lestari Wulandari',
            7 => 'Rizky Ramadhan',
            8 => 'Novianti Putri',
            9 => 'Bagus Setiaji',
            10 => 'Sri Wahyuni',
        ];

        $users = [];
        foreach ($names as $i => $name) {
            $email = sprintf('warga.dummy%02d@sigap.test', $i);
            $rt = $rts[$i];

            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'rt_id' => $rt->id,
                    'no_hp' => sprintf('0813550010%02d', $i),
                    'is_active' => true,
                ]
            );

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
                }

            $user->syncRoles([RoleName::MASYARAKAT->value]);
            $users[$i] = $user;
            }

        // Lengkapi akun Ketua RT 01 s.d. RT 10 dan tautkan kepala_user_id wilayah RT
        for ($num = 1; $num <= 10; $num++) {
            $rt = $rts[$num];
            $rtUser = User::query()->where('email', "rt{$num}@sigap.test")->first();

            if (! $rtUser) {
                $rtUser = User::query()->create([
                    'name' => "Ketua {$rt->nama}",
                    'email' => "rt{$num}@sigap.test",
                    'password' => Hash::make('password'),
                    'rt_id' => $rt->id,
                    'no_hp' => sprintf('0812345001%02d', $num),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
                $rtUser->syncRoles([RoleName::KETUA_RT->value]);
                }

            if (! $rt->kepala_user_id) {
                $rt->update(['kepala_user_id' => $rtUser->id]);
                $rts[$num] = $rt->fresh();
                }
            }

        return $users;
        }

    /**
     * 10 Kartu Keluarga + 20 Warga dummy (10 Kepala Keluarga tertaut user + 10 Anggota Keluarga).
     *
     * @param  array<int, Wilayah>  $rts
     * @param  array<int, User>  $wargaUsers
     * @return array<int, Warga>
     */
    private function seedKeluargaDanWarga(array $rts, array $wargaUsers): array
    {
        $pekerjaanList = ['Petani', 'Pedagang', 'Wiraswasta', 'Karyawan Swasta', 'Guru', 'Pengrajin', 'Peternak', 'Pegawai Swasta', 'Penjahit', 'Wirausaha'];
        $pendidikanList = ['SMA/SMK', 'D4/S1', 'SMP', 'D3', 'SMA/SMK', 'S2', 'SD', 'SMA/SMK', 'D4/S1', 'SMP'];
        $golDarahList = ['O', 'A', 'B', 'AB', 'O', 'A', 'B', 'O', 'A', 'AB'];

        $anggotaNama = [
            1 => ['Ratna Wijaya', 'P', '1992-05-14'],
            2 => ['Dimas Saputra', 'L', '1990-09-20'],
            3 => ['Sari Melati', 'P', '1994-03-11'],
            4 => ['Rendi Kurniawan', 'L', '1989-11-28'],
            5 => ['Yuni Astuti', 'P', '1993-07-09'],
            6 => ['Wahid Hidayat', 'L', '1988-02-19'],
            7 => ['Fitri Handayani', 'P', '1996-12-03'],
            8 => ['Arif Budiman', 'L', '1991-06-25'],
            9 => ['Nadia Safitri', 'P', '1995-08-17'],
            10 => ['Bima Pratama', 'L', '1987-04-30'],
        ];

        $wargas = [];

        for ($i = 1; $i <= 10; $i++) {
            $rt = $rts[$i];
            $noKk = sprintf('33010201012600%02d', $i);

            $kk = Keluarga::query()->firstOrCreate(
                ['no_kk_hash' => hash('sha256', $noKk)],
                [
                    'no_kk' => $noKk,
                    'rt_id' => $rt->id,
                    'alamat' => "Jl. Desa Makmur No. {$i}, {$rt->nama}",
                    'tanggal_terbit_kk' => now()->subYears(2)->toDateString(),
                    'status_kk' => 'aktif',
                    'kode_klasifikasi' => '470',
                ]
            );

            $isFemaleHead = in_array($i, [2, 4, 6, 8, 10], true);
            $dayPart = $isFemaleHead ? (10 + $i + 40) : (10 + $i);
            $nikHead = sprintf('330102%02d049000%02d', $dayPart, $i);

            $kepala = Warga::query()->firstOrCreate(
                ['nik_hash' => hash('sha256', $nikHead)],
                [
                    'user_id' => $wargaUsers[$i]->id,
                    'keluarga_id' => $kk->id,
                    'rt_id' => $rt->id,
                    'nik' => $nikHead,
                    'nama_lengkap' => $wargaUsers[$i]->name,
                    'jenis_kelamin' => $isFemaleHead ? 'P' : 'L',
                    'tempat_lahir' => 'Semarang',
                    'tanggal_lahir' => sprintf('1990-%02d-%02d', (($i - 1) % 12) + 1, 10 + $i),
                    'agama' => 'Islam',
                    'pekerjaan' => $pekerjaanList[$i - 1],
                    'pendidikan' => $pendidikanList[$i - 1],
                    'status_perkawinan' => 'Kawin',
                    'status_keluarga' => 'kepala_keluarga',
                    'status_kependudukan' => 'aktif',
                    'golongan_darah' => $golDarahList[$i - 1],
                    'kewarganegaraan' => 'WNI',
                    'alamat' => "Jl. Desa Makmur No. {$i}, {$rt->nama}",
                    'no_hp' => $wargaUsers[$i]->no_hp,
                ]
            );

            if (! $kk->kepala_warga_id) {
                $kk->update(['kepala_warga_id' => $kepala->id]);
                }

            [$namaAnggota, $jkAnggota, $tglAnggota] = $anggotaNama[$i];
            $dayAnggota = $jkAnggota === 'P' ? (12 + $i + 40) : (12 + $i);
            $nikAnggota = sprintf('330102%02d069201%02d', $dayAnggota, $i);

            Warga::query()->firstOrCreate(
                ['nik_hash' => hash('sha256', $nikAnggota)],
                [
                    'keluarga_id' => $kk->id,
                    'rt_id' => $rt->id,
                    'nik' => $nikAnggota,
                    'nama_lengkap' => $namaAnggota,
                    'jenis_kelamin' => $jkAnggota,
                    'tempat_lahir' => 'Kendal',
                    'tanggal_lahir' => $tglAnggota,
                    'agama' => 'Islam',
                    'pekerjaan' => $jkAnggota === 'P' ? 'IRT' : 'Karyawan Swasta',
                    'pendidikan' => 'SMA/SMK',
                    'status_perkawinan' => 'Kawin',
                    'status_keluarga' => $jkAnggota === 'P' ? 'istri' : 'suami',
                    'status_kependudukan' => 'aktif',
                    'golongan_darah' => $golDarahList[$i - 1],
                    'kewarganegaraan' => 'WNI',
                    'alamat' => "Jl. Desa Makmur No. {$i}, {$rt->nama}",
                ]
            );

            $wargas[$i] = $kepala;
            }

        return $wargas;
        }

    /**
     * Lengkapi FasilitasDesa menjadi total 10 fasilitas (5 dari FasilitasSeeder + 5 tambahan).
     *
     * @param  array<int, Wilayah>  $rts
     */
    private function seedFasilitasTambahan(array $rts): void
    {
        $items = [
            [
                'nama' => 'SD Negeri 02 Contoh',
                'kategori' => 'sd',
                'rt_id' => $rts[3]->id,
                'deskripsi' => 'Sekolah dasar negeri wilayah Dusun Sidomulyo lengkap perpustakaan.',
                'latitude' => -7.147600,
                'longitude' => 110.141900,
                'alamat' => 'Jl. Pendidikan Timur No. 8, RT 03',
                'kondisi' => 'baik',
                'status_kepemilikan' => 'milik_pemerintah',
                'tahun_dibangun' => 2008,
                'penanggung_jawab' => 'Kepala SDN 02 Contoh',
                'kontak' => '081234600001',
            ],
            [
                'nama' => 'Pasar Desa Karya Bakti',
                'kategori' => 'pasar',
                'rt_id' => $rts[4]->id,
                'deskripsi' => 'Pasar pagi tradisional pusat transaksi hasil pertanian dan UMKM desa.',
                'latitude' => -7.150400,
                'longitude' => 110.136600,
                'alamat' => 'Jl. Pasar Desa No. 12, RT 04',
                'kondisi' => 'baik',
                'status_kepemilikan' => 'milik_desa',
                'tahun_dibangun' => 2016,
                'penanggung_jawab' => 'Pengelola Pasar Desa',
                'kontak' => '081234600002',
            ],
            [
                'nama' => 'Gedung BUMDes Karya Makmur',
                'kategori' => 'bumdes',
                'rt_id' => $rts[6]->id,
                'deskripsi' => 'Pusat layanan unit usaha BUMDes, pembayaran PAMSIMAS, dan toko tani.',
                'latitude' => -7.147900,
                'longitude' => 110.139600,
                'alamat' => 'Dusun Sidomulyo RT 06',
                'kondisi' => 'baik',
                'status_kepemilikan' => 'milik_desa',
                'tahun_dibangun' => 2021,
                'penanggung_jawab' => 'Direktur BUMDes',
                'kontak' => '081234600003',
            ],
            [
                'nama' => 'Koperasi Unit Desa Sejahtera',
                'kategori' => 'koperasi',
                'rt_id' => $rts[8]->id,
                'deskripsi' => 'Koperasi simpan pinjam dan penyedia sarana produksi pertanian warga.',
                'latitude' => -7.147400,
                'longitude' => 110.145200,
                'alamat' => 'Dusun Sidomulyo RT 08',
                'kondisi' => 'rusak_ringan',
                'status_kepemilikan' => 'milik_swasta',
                'tahun_dibangun' => 2012,
                'penanggung_jawab' => 'Ketua KUD Sejahtera',
                'kontak' => '081234600004',
            ],
            [
                'nama' => 'Mushola Nurul Iman Ngemplak',
                'kategori' => 'musholla',
                'rt_id' => $rts[9]->id,
                'deskripsi' => 'Sarana ibadah, TPQ anak-anak, dan kegiatan pengajian warga RT 09-10.',
                'latitude' => -7.153500,
                'longitude' => 110.139400,
                'alamat' => 'Dusun Ngemplak RT 09',
                'kondisi' => 'baik',
                'status_kepemilikan' => 'milik_desa',
                'tahun_dibangun' => 2019,
                'penanggung_jawab' => 'Takmir Mushola',
                'kontak' => '081234600005',
            ],
        ];

        foreach ($items as $item) {
            FasilitasDesa::query()->firstOrCreate(['nama' => $item['nama']], $item);
            }
        }

    /**
     * 10 Pengumuman Pemerintah Desa aktif.
     *
     * @param  array<int, Wilayah>  $rts
     */
    private function seedPengumumanDummy(?User $kades, array $rts): void
    {
        $items = [
            ['judul' => 'Jadwal Pelayanan Administrasi Akhir Tahun Balai Desa', 'tipe' => 'semua', 'rt' => null, 'isi' => 'Pelayanan surat tatap muka dan verifikasi digital tetap buka Senin-Jumat pukul 08.00-15.00 WIB, sedangkan portal SIGAP menerima pengajuan daring 24 jam.'],
            ['judul' => 'Pemutakhiran Data Kependudukan & Kartu Keluarga Tahun 2026', 'tipe' => 'semua', 'rt' => null, 'isi' => 'Warga yang mengalami perubahan status pekerjaan, pendidikan, atau anggota keluarga diharapkan melapor ke Ketua RT atau menu Layanan Warga.'],
            ['judul' => 'Himbauan Kebersihan Saluran Drainase Jelang Hujan Lebat', 'tipe' => 'semua', 'rt' => null, 'isi' => 'Dimohon setiap rumah tangga tidak membuang sampah ke selokan guna mencegah genangan air di jalan lingkungan.'],
            ['judul' => 'Pembayaran Retribusi PAMSIMAS Melalui Loket BUMDes & RT', 'tipe' => 'semua', 'rt' => null, 'isi' => 'Pembayaran iuran air bersih bulan berjalan dibuka tanggal 1-15 setiap bulan melalui BUMDes Karya Makmur.'],
            ['judul' => 'Kegiatan Imunisasi & Pemeriksaan Lansia Posyandu Krajan', 'tipe' => 'rt', 'rt' => $rts[3]->id, 'isi' => 'Kader Posyandu Krajan mengundang balita dan lansia RT 03 untuk hadir di Balai RW 01 hari Rabu pukul 08.30 WIB.'],
            ['judul' => 'Jadwal Ronda Malam & Pengaktifan Pos Kamling RT 04', 'tipe' => 'rt', 'rt' => $rts[4]->id, 'isi' => 'Demi menjaga keamanan lingkungan, jadwal piket siskamling RT 04 kembali berlaku setiap malam mulai pukul 22.00 WIB.'],
            ['judul' => 'Sosialisasi Pemilahan Sampah Organik & Bank Sampah RW 03', 'tipe' => 'rt', 'rt' => $rts[6]->id, 'isi' => 'Warga Dusun Sidomulyo diundang mengikuti demo pembuatan kompos rumah tangga di pelataran Gedung BUMDes.'],
            ['judul' => 'Pendaftaran Pelatihan UMKM Kemasan & NIB Gratis', 'tipe' => 'semua', 'rt' => null, 'isi' => 'Pelaku usaha mikro desa yang belum memiliki Nomor Induk Berusaha dapat mendaftar di Kasi Pelayanan maksimal Jumat pekan ini.'],
            ['judul' => 'Pemadaman Sementara Listrik Pemeliharaan Jaringan Timur', 'tipe' => 'rt', 'rt' => $rts[8]->id, 'isi' => 'PLN menginformasikan pemeliharaan jaringan di area RT 08 pada hari Kamis pukul 09.00-13.00 WIB.'],
            ['judul' => 'Gebyar Pasar Murah & Donor Darah Hari Jadi Desa Contoh', 'tipe' => 'semua', 'rt' => null, 'isi' => 'Pemerintah desa bekerja sama dengan PMI menggelar donor darah dan bazar UMKM lokal di Lapangan Krida Muda akhir pekan ini.'],
        ];

        foreach ($items as $idx => $item) {
            PengumumanDesa::query()->firstOrCreate(
                ['judul' => $item['judul']],
                [
                    'isi' => $item['isi'],
                    'tipe' => $item['tipe'],
                    'rt_id' => $item['rt'],
                    'published_by' => $kades?->id ?? User::query()->value('id'),
                    'published_at' => now()->subHours(24 - $idx),
                    'expires_at' => now()->addDays(14 + $idx),
                    'is_active' => true,
                ]
            );
            }
        }

    /**
     * 10 Laporan Dummy + 10 LaporanProgress + 10 LaporanPendukung + AI Triage & Cluster poin.
     *
     * @param  array<int, Wilayah>  $rts
     * @param  array<int, User>  $wargaUsers
     * @return array<int, Laporan>
     */
    private function seedLaporanDanAktivitas(array $rts, array $wargaUsers, ?User $kades): array
    {
        $kategoriIds = KategoriLaporan::query()->pluck('id', 'slug');
        $fallbackKat = (int) ($kategoriIds->first() ?: 1);

        $defs = [
            [
                'nomor' => 'LAP-DMY-001',
                'rt' => 1,
                'user' => 1,
                'kat' => 'jalan-jembatan',
                'judul' => 'Perbaikan Talud & Jembatan Penghubung Dusun Krajan',
                'deskripsi' => 'Talud penahan tanah di sisi timur jembatan penghubung mulai tergerus aliran air hujan.',
                'lat' => -7.150100,
                'lng' => 110.139600,
                'alamat' => 'Jembatan Timur RT 01 Dusun Krajan',
                'prioritas' => 'tinggi',
                'poin' => 4,
                'status' => LaporanStatus::DIVALIDASI_KADES,
                'urgensi' => 'tinggi',
                'skor' => 88,
                'ringkasan' => 'Foto memperlihatkan gerusan talud sepanjang 4 meter di dekat pondasi jembatan akses utama.',
                'catatan_rt' => 'Sudah ditinjau bersama kadus dan diusulkan perbaikan cepat.',
                'catatan_kades' => 'Perbaikan selesai dengan pasangan batu kali dan beton penahan baru.',
                'penyelesaian' => 'Pasangan batu kali dan plesteran rampung 100%, jembatan aman dilalui.',
            ],
            [
                'nomor' => 'LAP-DMY-002',
                'rt' => 2,
                'user' => 2,
                'kat' => 'drainase-banjir',
                'judul' => 'Normalisasi Gorong-Gorong Utama Jl. Balai Desa',
                'deskripsi' => 'Sedimen tanah dan akar tanaman menyumbat aliran air sehingga meluap ke badan jalan.',
                'lat' => -7.150800,
                'lng' => 110.142300,
                'alamat' => 'Jl. Balai Desa Depan SD RT 02',
                'prioritas' => 'tinggi',
                'poin' => 4,
                'status' => LaporanStatus::DIVALIDASI_KADES,
                'urgensi' => 'tinggi',
                'skor' => 82,
                'ringkasan' => 'Genangan menutupi separuh jalur sekolah saat hujan deras karena mulut gorong-gorong tersumbat.',
                'catatan_rt' => 'Koordinasi penyedotan lumpur dengan Tim Desa selesai.',
                'catatan_kades' => 'Validasi lapangan tuntas, aliran air kembali lancar.',
                'penyelesaian' => 'Gorong-gorong dibersihkan tuntas dan tutup grill besi dipasang kembali.',
            ],
            [
                'nomor' => 'LAP-DMY-003',
                'rt' => 3,
                'user' => 3,
                'kat' => 'penerangan-jalan',
                'judul' => 'Pemasangan PJU LED Pertigaan Lapangan Olahraga',
                'deskripsi' => 'Area tikungan dekat lapangan olahraga gelap pada malam hari dan rawan kecelakaan.',
                'lat' => -7.150600,
                'lng' => 110.145200,
                'alamat' => 'Pertigaan Lapangan RT 03',
                'prioritas' => 'sedang',
                'poin' => 3,
                'status' => LaporanStatus::DIVALIDASI_KADES,
                'urgensi' => 'sedang',
                'skor' => 70,
                'ringkasan' => 'Kondisi penerangan minim pada simpang tiga jalan desa yang cukup padat kendaraan malam.',
                'catatan_rt' => 'Pengajuan titik PJU prioritas telah disepakati forum RT.',
                'catatan_kades' => 'Lampu PJU LED 60W telah terpasang dan menyala normal.',
                'penyelesaian' => 'Pemasangan tiang serta lampu LED selesai diuji coba malam hari.',
            ],
            [
                'nomor' => 'LAP-DMY-004',
                'rt' => 4,
                'user' => 4,
                'kat' => 'air-bersih-sanitasi',
                'judul' => 'Perbaikan Kebocoran Pipa Utama PAMSIMAS RW 02',
                'deskripsi' => 'Tekanan air ke rumah warga RT 04 dan RT 05 menurun akibat sambungan pipa retak.',
                'lat' => -7.150400,
                'lng' => 110.136800,
                'alamat' => 'Jl. Anggrek Barat RT 04 RW 02',
                'prioritas' => 'tinggi',
                'poin' => 3,
                'status' => LaporanStatus::DIVALIDASI_KADES,
                'urgensi' => 'darurat',
                'skor' => 91,
                'ringkasan' => 'Kebocoran pipa distribusi air bersih memengaruhi pasokan puluhan KK di dua RT.',
                'catatan_rt' => 'Sudah dilaporkan ke teknisi PAMSIMAS dan BUMDes.',
                'catatan_kades' => 'Penggantian pipa HDPE tuntas dan distribusi air normal kembali.',
                'penyelesaian' => 'Pipa retak diganti sambungan baru dan diuji tekanan tanpa kebocoran.',
            ],
            [
                'nomor' => 'LAP-DMY-005',
                'rt' => 5,
                'user' => 5,
                'kat' => 'kebersihan-lingkungan',
                'judul' => 'Pembersihan Sampah Liar Tepi Saluran Irigasi RT 05',
                'deskripsi' => 'Tumpukan sampah plastik di tepi irigasi persawahan berpotensi menyumbat pintu air.',
                'lat' => -7.147600,
                'lng' => 110.136500,
                'alamat' => 'Tepi Irigasi Utara RT 05',
                'prioritas' => 'sedang',
                'poin' => 1,
                'status' => LaporanStatus::SELESAI_RT,
                'urgensi' => 'sedang',
                'skor' => 64,
                'ringkasan' => 'Penumpukan sampah non-organik terpantau sepanjang 10 meter di pinggir saluran.',
                'catatan_rt' => 'Sudah dibersihkan lewat kerja bakti warga RT 05 dan dipasang papan larangan.',
                'catatan_kades' => 'Segera lakukan validasi dan pasang spanduk imbauan.',
                'penyelesaian' => 'Area bersih, 12 karung sampah diangkut ke TPS desa.',
            ],
            [
                'nomor' => 'LAP-DMY-006',
                'rt' => 6,
                'user' => 6,
                'kat' => 'jaringan-telekomunikasi',
                'judul' => 'Penataan Kabel Jaringan Menjuntai Depan SDN 02',
                'deskripsi' => 'Kabel fiber optik kendor cukup rendah di depan gerbang sekolah dan membahayakan pengguna jalan.',
                'lat' => -7.147400,
                'lng' => 110.139700,
                'alamat' => 'Depan SDN 02 Dusun Sidomulyo RT 06',
                'prioritas' => 'tinggi',
                'poin' => 1,
                'status' => LaporanStatus::DALAM_PROSES,
                'urgensi' => 'tinggi',
                'skor' => 79,
                'ringkasan' => 'Kabel menggantung rendah sekitar 2,5 meter di atas jalur lintasan siswa sekolah dasar.',
                'catatan_rt' => 'Sudah diikat pengaman sementara sambil menunggu teknisi provider.',
                'catatan_kades' => 'Koordinasikan penarikan ulang dengan penyedia jaringan minggu ini.',
                'penyelesaian' => null,
            ],
            [
                'nomor' => 'LAP-DMY-007',
                'rt' => 7,
                'user' => 7,
                'kat' => 'fasilitas-umum',
                'judul' => 'Perbaikan Atap Pos Ronda & Papan Informasi RT 07',
                'deskripsi' => 'Beberapa lembar seng atap pos kamling bocor saat hujan disertai angin kencang.',
                'lat' => -7.147500,
                'lng' => 110.142400,
                'alamat' => 'Pos Kamling RT 07 Sidomulyo',
                'prioritas' => 'sedang',
                'poin' => 1,
                'status' => LaporanStatus::DALAM_PROSES,
                'urgensi' => 'rendah',
                'skor' => 45,
                'ringkasan' => 'Kerusakan ringan atap pos ronda mengurangi kenyamanan warga saat bertugas malam.',
                'catatan_rt' => 'Material seng dan kayu reng telah dibeli melalui kas swadaya RT.',
                'catatan_kades' => 'Lanjutkan perbaikan swadaya dan dokumentasikan hasilnya.',
                'penyelesaian' => null,
            ],
            [
                'nomor' => 'LAP-DMY-008',
                'rt' => 8,
                'user' => 8,
                'kat' => 'bencana-lingkungan',
                'judul' => 'Pemangkasan Dahan Pohon Rawan Tumbang di Bahu Jalan RT 08',
                'deskripsi' => 'Dahan pohon mangga besar miring ke arah kabel listrik utama dan jalan desa.',
                'lat' => -7.147700,
                'lng' => 110.145600,
                'alamat' => 'Jl. Penghubung RT 08 Sidomulyo',
                'prioritas' => 'tinggi',
                'poin' => 1,
                'status' => LaporanStatus::DIINSTRUKSIKAN,
                'urgensi' => 'tinggi',
                'skor' => 84,
                'ringkasan' => 'Tajuk pohon rimbun berdekatan dengan jaringan tegangan rendah di tikungan jalan.',
                'catatan_rt' => 'Memerlukan alat potong gergaji mesin dan pengamanan lalu lintas.',
                'catatan_kades' => 'Tim Kesiapsiagaan Desa segera pangkas dahan sebelum angin kencang.',
                'penyelesaian' => null,
            ],
            [
                'nomor' => 'LAP-DMY-009',
                'rt' => 9,
                'user' => 9,
                'kat' => 'keamanan-ketertiban',
                'judul' => 'Usulan Cermin Tikungan & Marka Kejut Dekat Mushola RT 09',
                'deskripsi' => 'Tikungan tajam dekat tempat mengaji anak sering dilalui sepeda motor dengan kecepatan tinggi.',
                'lat' => -7.153400,
                'lng' => 110.139700,
                'alamat' => 'Tikungan Mushola Nurul Iman RT 09',
                'prioritas' => 'sedang',
                'poin' => 1,
                'status' => LaporanStatus::DIAJUKAN_KE_KADES,
                'urgensi' => 'sedang',
                'skor' => 68,
                'ringkasan' => 'Visibilitas pengendara terbatas oleh tembok sudut pekarangan di dekat fasilitas anak.',
                'catatan_rt' => 'Warga mengusulkan cermin cembung jalan serta garis kejut keselamatan.',
                'catatan_kades' => null,
                'penyelesaian' => null,
            ],
            [
                'nomor' => 'LAP-DMY-010',
                'rt' => 10,
                'user' => 10,
                'kat' => 'layanan-sosial-warga',
                'judul' => 'Permohonan Kursi Roda & Akses Rampa Rumah Warga Lansia RT 10',
                'deskripsi' => 'Salah satu warga lansia sebatang kara membutuhkan alat bantu mobilitas dan perbaikan akses teras.',
                'lat' => -7.153600,
                'lng' => 110.142500,
                'alamat' => 'Dusun Ngemplak RT 10',
                'prioritas' => 'sedang',
                'poin' => 1,
                'status' => LaporanStatus::DIVERIFIKASI_RT,
                'urgensi' => 'sedang',
                'skor' => 74,
                'ringkasan' => 'Kunjungan RT memastikan warga lansia membutuhkan alat bantu mobilitas dari program sosial.',
                'catatan_rt' => 'Sudah diverifikasi RT, dikoordinasikan bersama kader kesra desa.',
                'catatan_kades' => null,
                'penyelesaian' => null,
            ],
        ];

        $laporanList = [];
        foreach ($defs as $i => $d) {
            $katId = (int) ($kategoriIds->get($d['kat']) ?: $fallbackKat);
            $laporan = Laporan::query()->firstOrCreate(
                ['nomor_laporan' => $d['nomor']],
                [
                    'user_id' => $wargaUsers[$d['user']]->id,
                    'kategori_id' => $katId,
                    'rt_id' => $rts[$d['rt']]->id,
                    'judul' => $d['judul'],
                    'deskripsi' => $d['deskripsi'],
                    'latitude' => $d['lat'],
                    'longitude' => $d['lng'],
                    'alamat_lokasi' => $d['alamat'],
                    'prioritas' => $d['prioritas'],
                    'poin_laporan' => $d['poin'],
                    'ai_verified' => true,
                    'ai_urgensi' => $d['urgensi'],
                    'ai_skor_urgensi' => $d['skor'],
                    'ai_ringkasan' => $d['ringkasan'],
                    'ai_analyzed_at' => now()->subDays(10 - $i),
                    'status' => $d['status'],
                    'jalur_penanganan' => in_array($d['status'], [LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::DALAM_PROSES, LaporanStatus::SELESAI_RT], true) ? 'mandiri' : 'kades',
                    'catatan_rt' => $d['catatan_rt'],
                    'catatan_kades' => $d['catatan_kades'],
                    'instruksi_penanggung_jawab' => $d['catatan_kades'] ? 'Tim Desa & Ketua RT' : null,
                    'instruksi_target_selesai' => $d['catatan_kades'] ? now()->addDays(3)->toDateString() : null,
                    'catatan_penyelesaian' => $d['penyelesaian'],
                    'catatan_validasi' => $d['status'] === LaporanStatus::DIVALIDASI_KADES ? 'Pekerjaan sesuai standar mutu desa.' : null,
                    'created_at' => now()->subDays(11 - $i),
                ]
            );

            $laporanList[$i + 1] = $laporan;
            }

        // 10 LaporanProgress pada laporan dalam proses / selesai
        $progressDefs = [
            [$laporanList[1], $rts[1]->kepala_user_id ?? $kades?->id, 'Survei awal kerusakan talud sepanjang 4 meter bersama Kepala Dusun.'],
            [$laporanList[1], $kades?->id, 'Material batu kali, pasir, dan semen tiba di lokasi pekerjaan RT 01.'],
            [$laporanList[2], $kades?->id, 'Tim pengerukan sedimen mulai membersihkan saluran depan SDN 01.'],
            [$laporanList[2], $kades?->id, 'Grill penutup besi terpasang dan aliran air diuji coba lancar.'],
            [$laporanList[3], $rts[3]->kepala_user_id ?? $kades?->id, 'Penentuan titik tiang PJU LED bersama tokoh masyarakat RT 03.'],
            [$laporanList[3], $kades?->id, 'Instalasi panel lampu LED 60W rampung dan menyala otomatis.'],
            [$laporanList[4], $kades?->id, 'Tim teknisi PAMSIMAS menutup katup sementara dan mengganti pipa HDPE retak.'],
            [$laporanList[5], $rts[5]->kepala_user_id ?? $kades?->id, 'Gotong royong warga RT 05 membersihkan sampah dan memasang papan larangan.'],
            [$laporanList[6], $rts[6]->kepala_user_id ?? $kades?->id, 'Pemasangan penyangga sementara kabel dan pengajuan penarikan resmi ke provider.'],
            [$laporanList[7], $rts[7]->kepala_user_id ?? $kades?->id, 'Rangka atap yang lapuk diganti dan penutup seng baru mulai dipasang.'],
        ];

        foreach ($progressDefs as [$lap, $authorId, $catatan]) {
            LaporanProgress::query()->firstOrCreate(
                ['laporan_id' => $lap->id, 'catatan' => $catatan],
                ['user_id' => $authorId]
            );
            }

        // 10 LaporanPendukung untuk 4 laporan cluster (menyesuaikan poin_laporan)
        $pendukungDefs = [
            [$laporanList[1], $wargaUsers[2], 'Sisi talud timur makin miring saat debit sungai naik', 18, -7.15014, 110.13965],
            [$laporanList[1], $wargaUsers[3], 'Aspal pinggir jembatan mulai retak karena talud tergerus', 24, -7.15018, 110.13954],
            [$laporanList[1], $wargaUsers[4], 'Mohon diperkuat sebelum musim panen agar truk tani aman', 31, -7.15005, 110.13971],
            [$laporanList[2], $wargaUsers[1], 'Air selokan depan SD meluap sampai pagar sekolah', 15, -7.15082, 110.14225],
            [$laporanList[2], $wargaUsers[3], 'Endapan lumpur di bak kontrol sangat tebal', 22, -7.15077, 110.14236],
            [$laporanList[2], $wargaUsers[5], 'Anak sekolah kesulitan melintas saat hujan sore', 28, -7.15084, 110.14232],
            [$laporanList[3], $wargaUsers[1], 'Tikungan sangat gelap setelah pukul 18.00 WIB', 19, -7.15064, 110.14518],
            [$laporanList[3], $wargaUsers[2], 'Sering nyaris terjadi senggolan motor karena minim cahaya', 26, -7.15058, 110.14524],
            [$laporanList[4], $wargaUsers[5], 'Keran air warga RT 05 hanya menetes sejak pagi', 34, -7.15035, 110.13684],
            [$laporanList[4], $wargaUsers[6], 'Terlihat rembesan air bersih keluar dari bahu jalan beraspal', 14, -7.15042, 110.13679],
        ];

        foreach ($pendukungDefs as [$lap, $supporter, $judul, $jarak, $lat, $lng]) {
            LaporanPendukung::query()->firstOrCreate(
                ['laporan_id' => $lap->id, 'user_id' => $supporter->id, 'judul' => $judul],
                [
                    'deskripsi' => "Dukungan laporan warga di sekitar lokasi utama: {$judul}.",
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'alamat_lokasi' => $lap->alamat_lokasi,
                    'jarak_meter' => $jarak,
                    'catatan_ai' => "Terdeteksi berjarak {$jarak} m dalam klaster laporan {$lap->nomor_laporan}.",
                ]
            );
            }

        return $laporanList;
        }

    /**
     * 10 pengajuan Surat mencakup 10 jenis surat + PDF resmi & 10 SuratVerifikasi QR.
     *
     * @param  array<int, Wilayah>  $rts
     * @param  array<int, User>  $wargaUsers
     */
    private function seedSuratDanVerifikasi(array $rts, array $wargaUsers): void
    {
        $jenisMap = JenisSurat::query()->orderBy('id')->get()->keyBy('slug');
        $suratService = app(SuratService::class);

        $defs = [
            ['code' => 'SRT-DMY-01', 'slug' => 'surat-keterangan-domisili', 'user' => 1, 'status' => SuratStatus::DITERBITKAN, 'scanned' => true, 'isian' => ['lama_tinggal' => '8 Tahun', 'keperluan' => 'Pembukaan Rekening Bank']],
            ['code' => 'SRT-DMY-02', 'slug' => 'surat-keterangan-usaha', 'user' => 2, 'status' => SuratStatus::DITERBITKAN, 'scanned' => true, 'isian' => ['nama_usaha' => 'Warung Kopi Kartika', 'bidang_usaha' => 'Kuliner & Minuman', 'alamat_usaha' => 'Jl. Desa Makmur No. 2, RT 02', 'keperluan' => 'Pengajuan KUR Mikro']],
            ['code' => 'SRT-DMY-03', 'slug' => 'surat-pengantar-skck', 'user' => 3, 'status' => SuratStatus::DITERBITKAN, 'scanned' => false, 'isian' => ['keperluan' => 'Melamar Kerja Sektor Manufaktur']],
            ['code' => 'SRT-DMY-04', 'slug' => 'surat-keterangan-tidak-mampu', 'user' => 4, 'status' => SuratStatus::DITERBITKAN, 'scanned' => true, 'isian' => ['jumlah_tanggungan' => '3', 'keperluan' => 'Pengajuan Beasiswa KIP Kuliah']],
            ['code' => 'SRT-DMY-05', 'slug' => 'surat-keterangan-penghasilan', 'user' => 5, 'status' => SuratStatus::DITERBITKAN, 'scanned' => false, 'isian' => ['nominal_penghasilan' => '2.400.000', 'keperluan' => 'Verifikasi UKT Perguruan Tinggi']],
            ['code' => 'SRT-DMY-06', 'slug' => 'surat-keterangan-belum-menikah', 'user' => 6, 'status' => SuratStatus::DITERBITKAN, 'scanned' => false, 'isian' => ['keperluan' => 'Persyaratan Administrasi Pernikahan KUA']],
            ['code' => 'SRT-DMY-07', 'slug' => 'surat-keterangan-kelahiran', 'user' => 7, 'status' => SuratStatus::DITERBITKAN, 'scanned' => true, 'isian' => ['nama_bayi' => 'Alfarizqi Ramadhan', 'jenis_kelamin_bayi' => 'Laki-laki', 'tanggal_lahir_bayi' => '25 November 2026', 'tempat_lahir_bayi' => 'Puskesmas Contoh']],
            ['code' => 'SRT-DMY-08', 'slug' => 'surat-keterangan-kematian', 'user' => 8, 'status' => SuratStatus::DITERBITKAN, 'scanned' => false, 'isian' => ['nama_almarhum' => 'H. Marjuki', 'tanggal_wafat' => '18 November 2026', 'lokasi_wafat' => 'Rumah Kediaman RT 08', 'sebab_wafat' => 'Usia Lanjut']],
            ['code' => 'SRT-DMY-09', 'slug' => 'surat-pengantar-pindah-domisili', 'user' => 9, 'status' => SuratStatus::DITERBITKAN, 'scanned' => false, 'isian' => ['alamat_tujuan' => 'Jl. Merpati No. 14, Kec. Ungaran Timur, Kab. Semarang', 'alasan_pindah' => 'Penempatan Kerja']],
            ['code' => 'SRT-DMY-10', 'slug' => 'surat-keterangan-kehilangan', 'user' => 10, 'status' => SuratStatus::DITERBITKAN, 'scanned' => true, 'isian' => ['barang_hilang' => 'Kartu Tanda Penduduk (KTP) Asli', 'lokasi_hilang' => 'Sekitar Pasar Desa Karya Bakti']],
            ['code' => 'SRT-DMY-11', 'slug' => 'surat-keterangan-domisili', 'user' => 10, 'status' => SuratStatus::MENUNGGU_KADES, 'scanned' => false, 'isian' => ['lama_tinggal' => '5 Tahun', 'keperluan' => 'Pendaftaran BPJS Kesehatan Mandiri']],
        ];

        foreach ($defs as $i => $d) {
            $jenis = $jenisMap->get($d['slug']) ?? $jenisMap->first();
            if (! $jenis) {
                continue;
                }

            $user = $wargaUsers[$d['user']];
            $rt = $rts[$d['user']];

            $existing = Surat::query()
                ->where('user_id', $user->id)
                ->where('jenis_surat_id', $jenis->id)
                ->get()
                ->first(fn (Surat $s): bool => ($s->data_isian['dummy_code'] ?? null) === $d['code']);

            if (! $existing) {
                $existing = Surat::query()->create([
                    'user_id' => $user->id,
                    'jenis_surat_id' => $jenis->id,
                    'rt_id' => $rt->id,
                    'status' => $d['status'],
                    'data_isian' => array_merge($d['isian'], ['dummy_code' => $d['code']]),
                    'catatan_rt' => "Data pemohon telah diverifikasi oleh Ketua {$rt->nama}.",
                    'catatan_kades' => $d['status'] === SuratStatus::DITERBITKAN ? 'Disetujui & ditandatangani digital oleh Kepala Desa.' : null,
                    'tanggal_pengajuan' => now()->subDays(12 - $i),
                    'tanggal_terbit' => $d['status'] === SuratStatus::DITERBITKAN ? now()->subDays(10 - $i) : null,
                ]);
                }

            if ($existing->status === SuratStatus::DITERBITKAN && blank($existing->file_pdf)) {
                $suratService->generatePdf($existing);
                }

            if ($existing->status === SuratStatus::DITERBITKAN) {
                $token = $suratService->generateQrToken($existing);
                if ($d['scanned']) {
                    SuratVerifikasi::query()
                        ->where('token', $token)
                        ->whereNull('scanned_at')
                        ->update([
                            'scanned_at' => now()->subDays(3),
                            'ip_address' => '127.0.0.1',
                        ]);
                    }
                }
            }
        }

    /**
     * 10 riwayat MutasiWarga (lahir, pindah_masuk, pindah_keluar, wafat).
     * Mutasi keluar/wafat ditautkan pada warga khusus non-kepala agar warga aktif tetap utuh.
     *
     * @param  array<int, Wilayah>  $rts
     */
    private function seedMutasiWarga(array $rts, ?User $admin): void
    {
        $specs = [
            ['nik' => '3301020111260101', 'nama' => 'Alfarizqi Ramadhan', 'jk' => 'L', 'rt' => 7, 'tipe' => 'lahir', 'ket' => 'Kelahiran anak pertama di Puskesmas Desa Contoh.', 'days' => 14],
            ['nik' => '3301024511260102', 'nama' => 'Nayla Az-Zahra', 'jk' => 'P', 'rt' => 2, 'tipe' => 'lahir', 'ket' => 'Kelahiran putri keluarga Bpk. Dimas Saputra.', 'days' => 28],
            ['nik' => '3301021210260103', 'nama' => 'Kenzo Pratama', 'jk' => 'L', 'rt' => 5, 'tipe' => 'lahir', 'ket' => 'Pencatatan kelahiran baru melalui Bidan Desa.', 'days' => 42],
            ['nik' => '3301021405950104', 'nama' => 'Galih Prakoso', 'jk' => 'L', 'rt' => 1, 'tipe' => 'pindah_masuk', 'ket' => 'Penduduk pindah masuk dari Kecamatan Ambarawa.', 'days' => 20],
            ['nik' => '3301025607970105', 'nama' => 'Maya Puspitasari', 'jk' => 'P', 'rt' => 4, 'tipe' => 'pindah_masuk', 'ket' => 'Mutasi datang mengikuti domisili suami di RT 04.', 'days' => 35],
            ['nik' => '3301021908920106', 'nama' => 'Rudi Hartanto', 'jk' => 'L', 'rt' => 9, 'tipe' => 'pindah_masuk', 'ket' => 'Pendatang baru bekerja sebagai tenaga pendidik.', 'days' => 50],
            ['nik' => '3301022103890107', 'nama' => 'Tono Sutrisno', 'jk' => 'L', 'rt' => 6, 'tipe' => 'pindah_keluar', 'ket' => 'Pindah domisili kerja ke Kota Semarang.', 'days' => 18],
            ['nik' => '3301026204940108', 'nama' => 'Anisa Rahmawati', 'jk' => 'P', 'rt' => 3, 'tipe' => 'pindah_keluar', 'ket' => 'Mutasi keluar antar-kabupaten sesuai SKPWNI.', 'days' => 30],
            ['nik' => '3301020501480109', 'nama' => 'H. Marjuki', 'jk' => 'L', 'rt' => 8, 'tipe' => 'wafat', 'ket' => 'Meninggal dunia karena usia lanjut di RT 08.', 'days' => 19],
            ['nik' => '3301024802520110', 'nama' => 'Hj. Sukarti', 'jk' => 'P', 'rt' => 10, 'tipe' => 'wafat', 'ket' => 'Meninggal dunia akibat sakit di RSUD.', 'days' => 45],
        ];

        $kkByRt = Keluarga::query()->whereIn('rt_id', collect($rts)->pluck('id'))->get()->keyBy('rt_id');

        foreach ($specs as $s) {
            $rt = $rts[$s['rt']];
            $warga = Warga::query()->firstOrCreate(
                ['nik_hash' => hash('sha256', $s['nik'])],
                [
                    'keluarga_id' => $kkByRt->get($rt->id)?->id,
                    'rt_id' => $rt->id,
                    'nik' => $s['nik'],
                    'nama_lengkap' => $s['nama'],
                    'jenis_kelamin' => $s['jk'],
                    'tempat_lahir' => 'Semarang',
                    'tanggal_lahir' => $s['tipe'] === 'lahir' ? now()->subDays($s['days'])->toDateString() : '1988-05-12',
                    'agama' => 'Islam',
                    'pekerjaan' => $s['tipe'] === 'lahir' ? 'Tidak Bekerja' : 'Wiraswasta',
                    'status_keluarga' => 'famili_lain',
                    'status_kependudukan' => 'aktif',
                    'alamat' => "Dusun Desa Contoh {$rt->nama}",
                ]
            );

            $tanggal = now()->subDays($s['days'])->toDateString();

            MutasiWarga::query()->firstOrCreate(
                [
                    'warga_id' => $warga->id,
                    'tipe' => $s['tipe'],
                    'tanggal' => $tanggal,
                ],
                [
                    'keterangan' => $s['ket'],
                    'user_id' => $admin?->id,
                ]
            );
            }
        }

    /**
     * 10 notifikasi in-app dummy di berbagai role.
     *
     * @param  array<int, Wilayah>  $rts
     * @param  array<int, User>  $wargaUsers
     * @param  array<int, Laporan>  $laporanList
     */
    private function seedNotifikasiDummy(?User $admin, ?User $kades, array $rts, array $wargaUsers, array $laporanList): void
    {
        $rt1User = $rts[1]->kepala_user_id ? User::find($rts[1]->kepala_user_id) : User::where('email', 'rt1@sigap.test')->first();

        $defs = [
            [$admin, 'Rekap Sinkronisasi 10 RT Lengkap', 'Seluruh batas spasial RT 01 sampai RT 10 kini terdata aktif.', 'success', route('admin.wilayah.index')],
            [$admin, '10 Jenis Template Surat Siap Pakai', 'Template HTML dan form warga untuk 10 kategori surat sudah tersedia.', 'info', route('admin.jenis-surat.index')],
            [$kades, 'Laporan Prioritas RT 09 Diajukan', 'Usulan cermin tikungan dan marka kejut dekat Mushola RT 09 siap ditinjau.', 'warning', route('kades.laporan.index')],
            [$kades, 'Permohonan Surat Kehilangan Menunggu TTD', 'Pengajuan Surat Keterangan Kehilangan dari Sri Wahyuni menunggu persetujuan.', 'info', route('kades.surat.index')],
            [$rt1User, 'Validasi Kepala Desa Selesai (LAP-DMY-001)', 'Laporan perbaikan talud jembatan Dusun Krajan telah divalidasi tuntas.', 'success', route('rt.riwayat.index')],
            [$wargaUsers[1], 'Laporan Anda Telah Divalidasi Kades', 'Perbaikan Talud & Jembatan Dusun Krajan dinyatakan selesai.', 'success', route('publik.laporan.detail', $laporanList[1])],
            [$wargaUsers[2], 'Surat Keterangan Usaha Diterbitkan', 'File PDF resmi disertai QR verifikasi siap diunduh di portal warga.', 'success', route('masyarakat.surat.index')],
            [$wargaUsers[3], 'PJU Pertigaan Lapangan Sudah Menyala', 'Terima kasih atas laporan Anda, pemasangan PJU LED telah selesai.', 'success', route('publik.laporan.detail', $laporanList[3])],
            [$wargaUsers[4], 'Laporan Kebocoran Pipa PAMSIMAS Tuntas', 'Aliran air bersih di RW 02 sudah kembali normal dan stabil.', 'success', route('publik.laporan.detail', $laporanList[4])],
            [$wargaUsers[10], 'Pengajuan Surat Diteruskan ke Kades', 'Surat Keterangan Kehilangan Anda sedang menunggu persetujuan Kepala Desa.', 'info', route('masyarakat.surat.index')],
        ];

        foreach ($defs as [$user, $judul, $pesan, $tipe, $url]) {
            if (! $user) {
                continue;
                }

            Notifikasi::query()->firstOrCreate(
                ['user_id' => $user->id, 'judul' => $judul],
                [
                    'pesan' => $pesan,
                    'tipe' => $tipe,
                    'url' => $url,
                ]
            );
            }
        }
}
