<?php

namespace App\Enums;

enum AlurPersetujuanSurat: string
{
    case RT = 'rt';
    case KADES = 'kades';

    public function label(): string
    {
        return match ($this) {
            self::RT => 'Persetujuan Ketua RT',
            self::KADES => 'Langsung Kepala Desa',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::RT => 'Via Ketua RT',
            self::KADES => 'Langsung Kades',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::RT => 'Surat dikirim ke Ketua RT. Setelah Ketua RT menyetujui, surat langsung diterbitkan secara otomatis.',
            self::KADES => 'Surat langsung dikirim ke Kepala Desa tanpa melalui RT. Setelah Kepala Desa menyetujui, surat langsung diterbitkan secara otomatis.',
        };
    }

    public function initialSuratStatus(): SuratStatus
    {
        return match ($this) {
            self::RT => SuratStatus::DIAJUKAN,
            self::KADES => SuratStatus::MENUNGGU_KADES,
        };
    }
}
