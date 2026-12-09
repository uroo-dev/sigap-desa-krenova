<?php

namespace App\Enums;

enum PrioritasLaporan: string
{
    case TINGGI = 'tinggi';
    case SEDANG = 'sedang';
    case RENDAH = 'rendah';

    public function label(): string
    {
        return match ($this) {
            self::TINGGI => 'Tinggi',
            self::SEDANG => 'Sedang',
            self::RENDAH => 'Rendah',
        };
    }

    public function rankOptionLabel(): string
    {
        return match ($this) {
            self::TINGGI => 'Peringkat 1 — Prioritas Tinggi',
            self::SEDANG => 'Peringkat 2 — Prioritas Sedang',
            self::RENDAH => 'Peringkat 3 — Prioritas Rendah',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::TINGGI => 'danger',
            self::SEDANG => 'warning',
            self::RENDAH => 'neutral',
        };
    }

    /**
     * @return list<self>
     */
    public static function orderedCases(): array
    {
        return [
            self::TINGGI,
            self::SEDANG,
            self::RENDAH,
        ];
    }
}
