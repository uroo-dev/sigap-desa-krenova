<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StrukturJabatan extends Model
{
    protected $table = 'struktur_jabatan';

    protected $fillable = [
        'kode',
        'nama',
        'bagian',
        'parent_id',
        'urutan',
        'wajib_wilayah',
        'tampil_di_bagan',
        'aktif',
        'keterangan',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'bagian' => 'sekretariat',
        'urutan' => 10,
        'wajib_wilayah' => false,
        'tampil_di_bagan' => true,
        'aktif' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'wajib_wilayah' => 'boolean',
            'tampil_di_bagan' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Label kelompok cabang pada Bagan Struktur Organisasi Pemerintah Desa.
     *
     * @return array<string, string>
     */
    public static function bagianOptions(): array
    {
        return [
            'pimpinan' => 'Pimpinan Puncak (Kepala Desa)',
            'sekretariat' => 'Sekretariat Desa (Cabang Kanan / Unsur Staf)',
            'teknis' => 'Pelaksana Teknis / Kasi (Cabang Kiri)',
            'kewilayahan' => 'Pelaksana Kewilayahan (Cabang Bawah / Kadus-RW-RT)',
            'tambahan' => 'Kelembagaan / Pengurus Tambahan',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('id');
    }

    public function aparatur(): HasMany
    {
        return $this->hasMany(AparaturDesa::class, 'struktur_jabatan_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function getBagianLabelAttribute(): string
    {
        return self::bagianOptions()[$this->bagian] ?? ucfirst((string) $this->bagian);
    }
}
