<?php

namespace App\Models;

use App\Enums\PrioritasLaporan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriLaporan extends Model
{
    protected $table = 'kategori_laporan';

    protected $fillable = [
        'nama',
        'slug',
        'deskripsi',
        'ikon',
        'prioritas_bawaan',
        'aktif',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'prioritas_bawaan' => PrioritasLaporan::SEDANG->value,
        'aktif' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prioritas_bawaan' => PrioritasLaporan::class,
            'aktif' => 'boolean',
        ];
    }

    public function prioritasBawaan(): PrioritasLaporan
    {
        return $this->prioritas_bawaan instanceof PrioritasLaporan
            ? $this->prioritas_bawaan
            : (PrioritasLaporan::tryFrom((string) $this->prioritas_bawaan) ?? PrioritasLaporan::SEDANG);
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'kategori_id');
    }
}
