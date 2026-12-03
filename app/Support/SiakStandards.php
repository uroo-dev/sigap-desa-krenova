<?php

namespace App\Support;

/**
 * Standar referensi SIAK (Sistem Informasi Administrasi Kependudukan)
 * serta klasifikasi wilayah & fasilitas desa Indonesia.
 */
final class SiakStandards
{
    /**
     * @var list<string>
     */
    public const AGAMA = [
        'Islam',
        'Kristen',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
        'Kepercayaan',
    ];

    /**
     * @var list<string>
     */
    public const PEKERJAAN = [
        'Petani',
        'Nelayan',
        'Pedagang',
        'PNS',
        'TNI/Polri',
        'Karyawan Swasta',
        'Wiraswasta',
        'Buruh',
        'IRT',
        'Pelajar/Mahasiswa',
        'Tidak Bekerja',
        'Pensiunan',
        'Perangkat Desa',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    public const PENDIDIKAN = [
        'Tidak/Belum Sekolah',
        'SD',
        'SMP',
        'SMA/SMK',
        'D1',
        'D2',
        'D3',
        'D4/S1',
        'S2',
        'S3',
    ];

    /**
     * @var list<string>
     */
    public const STATUS_PERKAWINAN = [
        'Belum Kawin',
        'Kawin',
        'Cerai Hidup',
        'Cerai Mati',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_KELUARGA = [
        'kepala_keluarga' => 'Kepala Keluarga',
        'suami' => 'Suami',
        'istri' => 'Istri',
        'anak' => 'Anak',
        'menantu' => 'Menantu',
        'cucu' => 'Cucu',
        'orang_tua' => 'Orang Tua',
        'famili_lain' => 'Famili Lain',
        'lainnya' => 'Lainnya',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_KEPENDUDUKAN = [
        'aktif' => 'Aktif',
        'pindah' => 'Pindah',
        'wafat' => 'Wafat',
        'hilang' => 'Hilang',
    ];

    /**
     * @var list<string>
     */
    public const GOLONGAN_DARAH = [
        'A',
        'B',
        'AB',
        'O',
        'Tidak Tahu',
    ];

    /**
     * @var list<string>
     */
    public const KEWARGANEGARAAN = [
        'WNI',
        'WNA',
    ];

    /**
     * @var list<string>
     */
    public const DISABILITAS = [
        'Tidak Ada',
        'Tuna Netra',
        'Tuna Rungu',
        'Tuna Wicara',
        'Tuna Daksa',
        'Tuna Grahita',
        'Disabilitas Mental',
        'Disabilitas Ganda',
        'Lainnya',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_KK = [
        'aktif' => 'Aktif',
        'pindah' => 'Pindah',
        'gabung' => 'Gabung',
        'pisah' => 'Pisah',
    ];

    /**
     * Kategori fasilitas desa lengkap (tetap kompatibel dengan kategori legacy: pendidikan, kesehatan, ibadah, olahraga, umum).
     *
     * @var array<string, string>
     */
    public const FASILITAS_KATEGORI = [
        'kantor_desa' => 'Balai / Kantor Desa',
        'paud' => 'Sekolah — PAUD',
        'tk' => 'Sekolah — TK',
        'sd' => 'Sekolah — SD',
        'smp' => 'Sekolah — SMP',
        'sma' => 'Sekolah — SMA',
        'smk' => 'Sekolah — SMK',
        'slb' => 'Sekolah — SLB',
        'pendidikan' => 'Pendidikan Lainnya',
        'puskesmas' => 'Kesehatan — Puskesmas',
        'pustu' => 'Kesehatan — Pustu',
        'posyandu' => 'Kesehatan — Posyandu',
        'klinik' => 'Kesehatan — Klinik',
        'apotek' => 'Kesehatan — Apotek',
        'rumah_sakit' => 'Kesehatan — Rumah Sakit',
        'kesehatan' => 'Kesehatan Lainnya',
        'masjid' => 'Ibadah — Masjid',
        'musholla' => 'Ibadah — Musholla',
        'gereja' => 'Ibadah — Gereja',
        'pura' => 'Ibadah — Pura',
        'vihara' => 'Ibadah — Vihara',
        'klenteng' => 'Ibadah — Klenteng',
        'ibadah' => 'Tempat Ibadah Lainnya',
        'pasar' => 'Ekonomi — Pasar',
        'toko' => 'Ekonomi — Toko / UMKM',
        'koperasi' => 'Ekonomi — Koperasi',
        'bumdes' => 'Ekonomi — BUMDes',
        'olahraga' => 'Olahraga — Lapangan',
        'makam' => 'TPU / Makam',
        'jalan_desa' => 'Infrastruktur — Jalan Desa',
        'jalan_kabupaten' => 'Infrastruktur — Jalan Kabupaten',
        'jalan_provinsi' => 'Infrastruktur — Jalan Provinsi',
        'listrik' => 'Infrastruktur — Listrik',
        'pdam' => 'Infrastruktur — PDAM / Air Bersih',
        'internet' => 'Infrastruktur — Internet / BTS',
        'umum' => 'Umum / Lainnya',
    ];

    /**
     * @var array<string, string>
     */
    public const FASILITAS_KONDISI = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
    ];

    /**
     * @var array<string, string>
     */
    public const FASILITAS_STATUS_KEPEMILIKAN = [
        'milik_desa' => 'Milik Desa',
        'milik_pribadi' => 'Milik Pribadi',
        'milik_pemerintah' => 'Milik Pemerintah',
        'milik_swasta' => 'Milik Swasta',
    ];

    /**
     * Validasi struktur 16-digit NIK standar SIAK Indonesia:
     * PPKKCC DDMMYY SSSS (kode wilayah non-00, tanggal 01-31 / 41-71, bulan 01-12, urut 0001-9999).
     */
    public static function validateNikStructure(string $nik): ?string
    {
        if (! preg_match('/^\d{16}$/', $nik)) {
            return 'NIK wajib terdiri atas tepat 16 digit angka.';
        }

        $prov = substr($nik, 0, 2);
        $kab = substr($nik, 2, 2);
        $kec = substr($nik, 4, 2);

        if ($prov === '00' || $kab === '00' || $kec === '00') {
            return 'Kode wilayah pada 6 digit awal NIK tidak valid (tidak boleh 00).';
        }

        $day = (int) substr($nik, 6, 2);
        $month = (int) substr($nik, 8, 2);
        $seq = substr($nik, 12, 4);

        $isMaleDay = $day >= 1 && $day <= 31;
        $isFemaleDay = $day >= 41 && $day <= 71;

        if (! $isMaleDay && ! $isFemaleDay) {
            return 'Digit tanggal lahir (digit 7-8) pada NIK tidak valid menurut standar SIAK.';
        }

        if ($month < 1 || $month > 12) {
            return 'Digit bulan lahir (digit 9-10) pada NIK harus antara 01 sampai 12.';
        }

        if ($seq === '0000') {
            return 'Nomor urut pendaftaran (4 digit terakhir) pada NIK tidak boleh 0000.';
        }

        return null;
    }

    /**
     * Ekstrak metadata terbaca dari NIK 16-digit valid untuk pratinjau UI.
     *
     * @return array{valid: bool, kode_wilayah: string, jenis_kelamin: string|null, tanggal_hint: string|null}
     */
    public static function parseNikInfo(string $nik): array
    {
        if (self::validateNikStructure($nik) !== null) {
            return [
                'valid' => false,
                'kode_wilayah' => '',
                'jenis_kelamin' => null,
                'tanggal_hint' => null,
            ];
        }

        $rawDay = (int) substr($nik, 6, 2);
        $month = (int) substr($nik, 8, 2);
        $year2 = (int) substr($nik, 10, 2);
        $isFemale = $rawDay > 40;
        $day = $isFemale ? $rawDay - 40 : $rawDay;
        $fullYear = $year2 <= (int) date('y') ? 2000 + $year2 : 1900 + $year2;

        return [
            'valid' => true,
            'kode_wilayah' => substr($nik, 0, 2).'.'.substr($nik, 2, 2).'.'.substr($nik, 4, 2),
            'jenis_kelamin' => $isFemale ? 'P' : 'L',
            'tanggal_hint' => sprintf('%02d/%02d/%04d', $day, $month, $fullYear),
        ];
    }

    /**
     * Validasi format nomor KK 16-digit standar SIAK.
     */
    public static function validateNoKkStructure(string $noKk): ?string
    {
        if (! preg_match('/^\d{16}$/', $noKk)) {
            return 'Nomor KK wajib terdiri atas tepat 16 digit angka.';
        }

        if (substr($noKk, 0, 2) === '00' || substr($noKk, 2, 2) === '00' || substr($noKk, 4, 2) === '00') {
            return 'Kode wilayah pada 6 digit awal Nomor KK tidak valid.';
        }

        if (substr($noKk, 12, 4) === '0000') {
            return 'Nomor urut 4 digit terakhir Nomor KK tidak boleh 0000.';
        }

        return null;
    }

    public static function statusKeluargaLabel(?string $value): string
    {
        return self::STATUS_KELUARGA[(string) $value] ?? ucfirst(str_replace('_', ' ', (string) $value));
    }

    public static function statusKependudukanLabel(?string $value): string
    {
        return self::STATUS_KEPENDUDUKAN[(string) $value] ?? ucfirst((string) $value);
    }

    public static function fasilitasKategoriLabel(?string $value): string
    {
        return self::FASILITAS_KATEGORI[(string) $value] ?? ucfirst(str_replace('_', ' ', (string) $value));
    }
}
