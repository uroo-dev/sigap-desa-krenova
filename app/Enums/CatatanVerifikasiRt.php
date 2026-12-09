<?php

namespace App\Enums;

/**
 * Daftar catatan cepat (enum) untuk tindakan verifikasi & penolakan laporan oleh Ketua RT.
 */
enum CatatanVerifikasiRt: string
{
    case SESUAI_LAPANGAN = 'Sudah dicek di lapangan dan kondisi sesuai laporan warga.';
    case TANGANI_GOTONG_ROYONG = 'Sudah disurvei di lokasi, segera ditangani bersama warga RT.';
    case BUTUH_DUKUNGAN_KADES = 'Memerlukan penanganan teknis atau dukungan anggaran Pemerintah Desa.';
    case TINDAK_LANJUT_DARURAT = 'Kondisi mendesak di lapangan, diprioritaskan untuk segera ditangani.';
    case BUKAN_FASILITAS_UMUM = 'Lokasi yang dilaporkan bukan merupakan fasilitas umum atau aset warga.';
    case SUDAH_TERTANGANI = 'Permasalahan serupa di titik lokasi ini sudah tertangani sebelumnya.';
    case LOKASI_TIDAK_DITEMUKAN = 'Lokasi atau objek laporan tidak ditemukan saat pengecekan di lapangan.';
    case DILUAR_WILAYAH_RT = 'Titik lokasi laporan berada di luar batas wilayah RT ini.';

    public function label(): string
    {
        return match ($this) {
            self::SESUAI_LAPANGAN => 'Sesuai kondisi di lapangan',
            self::TANGANI_GOTONG_ROYONG => 'Tangani gotong royong RT',
            self::BUTUH_DUKUNGAN_KADES => 'Butuh dukungan Pemerintah Desa',
            self::TINDAK_LANJUT_DARURAT => 'Prioritas / segera ditangani',
            self::BUKAN_FASILITAS_UMUM => 'Bukan fasilitas umum',
            self::SUDAH_TERTANGANI => 'Sudah tertangani sebelumnya',
            self::LOKASI_TIDAK_DITEMUKAN => 'Lokasi tidak ditemukan',
            self::DILUAR_WILAYAH_RT => 'Di luar wilayah RT ini',
        };
    }

    /**
     * @return list<self>
     */
    public static function approvalOptions(): array
    {
        return [
            self::SESUAI_LAPANGAN,
            self::TANGANI_GOTONG_ROYONG,
            self::BUTUH_DUKUNGAN_KADES,
            self::TINDAK_LANJUT_DARURAT,
        ];
    }

    /**
     * @return list<self>
     */
    public static function rejectionOptions(): array
    {
        return [
            self::BUKAN_FASILITAS_UMUM,
            self::SUDAH_TERTANGANI,
            self::LOKASI_TIDAK_DITEMUKAN,
            self::DILUAR_WILAYAH_RT,
        ];
    }
}
