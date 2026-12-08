<?php

namespace App\Enums;

/**
 * Daftar jabatan resmi aparatur pemerintah desa sesuai Permendagri No. 47 Tahun 2016.
 */
enum JabatanAparatur: string
{
    case KEPALA_DESA = 'kepala_desa';
    case SEKRETARIS_DESA = 'sekretaris_desa';
    case KAUR_TU_UMUM = 'kaur_tu_umum';
    case KAUR_KEUANGAN = 'kaur_keuangan';
    case KAUR_PERENCANAAN = 'kaur_perencanaan';
    case KAUR_UMUM_PERENCANAAN = 'kaur_umum_perencanaan';
    case KASI_PEMERINTAHAN = 'kasi_pemerintahan';
    case KASI_KESEJAHTERAAN = 'kasi_kesejahteraan';
    case KASI_PELAYANAN = 'kasi_pelayanan';
    case KEPALA_DUSUN = 'kepala_dusun';
    case KETUA_RW = 'ketua_rw';
    case KETUA_RT = 'ketua_rt';
    case STAF = 'staf';

    public function label(): string
    {
        return match ($this) {
            self::KEPALA_DESA => 'Kepala Desa',
            self::SEKRETARIS_DESA => 'Sekretaris Desa',
            self::KAUR_TU_UMUM => 'Kaur TU & Umum',
            self::KAUR_KEUANGAN => 'Kaur Keuangan',
            self::KAUR_PERENCANAAN => 'Kaur Perencanaan',
            self::KAUR_UMUM_PERENCANAAN => 'Kaur Umum & Perencanaan',
            self::KASI_PEMERINTAHAN => 'Kasi Pemerintahan',
            self::KASI_KESEJAHTERAAN => 'Kasi Kesejahteraan',
            self::KASI_PELAYANAN => 'Kasi Pelayanan',
            self::KEPALA_DUSUN => 'Kepala Dusun',
            self::KETUA_RW => 'Ketua RW',
            self::KETUA_RT => 'Ketua RT',
            self::STAF => 'Staf',
        };
    }

    /**
     * Apakah jabatan wajib/lazim tertaut ke unit wilayah (Dusun/RW/RT).
     */
    public function requiresWilayah(): bool
    {
        return in_array($this, [self::KEPALA_DUSUN, self::KETUA_RW, self::KETUA_RT], true);
    }

    /**
     * Urutan struktur organisasi untuk tampilan hierarki & direktori.
     */
    public function urutan(): int
    {
        return match ($this) {
            self::KEPALA_DESA => 1,
            self::SEKRETARIS_DESA => 2,
            self::KAUR_TU_UMUM => 3,
            self::KAUR_KEUANGAN => 4,
            self::KAUR_PERENCANAAN => 5,
            self::KAUR_UMUM_PERENCANAAN => 6,
            self::KASI_PEMERINTAHAN => 7,
            self::KASI_KESEJAHTERAAN => 8,
            self::KASI_PELAYANAN => 9,
            self::KEPALA_DUSUN => 10,
            self::KETUA_RW => 11,
            self::KETUA_RT => 12,
            self::STAF => 13,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
