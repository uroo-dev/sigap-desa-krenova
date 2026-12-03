<?php

namespace App\Models;

use App\Support\SiakStandards;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FasilitasDesa extends Model
{
    protected $table = 'fasilitas_desa';

    protected $fillable = [
        'nama',
        'kategori',
        'rt_id',
        'deskripsi',
        'foto',
        'foto_galeri',
        'latitude',
        'longitude',
        'alamat',
        'kondisi',
        'status_kepemilikan',
        'tahun_dibangun',
        'penanggung_jawab',
        'kontak',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kategori' => 'umum',
        'kondisi' => 'baik',
        'status_kepemilikan' => 'milik_desa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'foto_galeri' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'tahun_dibangun' => 'integer',
        ];
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'rt_id');
    }

    public function getKategoriLabelAttribute(): string
    {
        return SiakStandards::fasilitasKategoriLabel($this->kategori);
    }

    /**
     * @return list<string>
     */
    public function allPhotos(): array
    {
        $photos = [];
        if (filled($this->foto)) {
            $photos[] = (string) $this->foto;
        }
        if (is_array($this->foto_galeri)) {
            foreach ($this->foto_galeri as $item) {
                if (is_string($item) && $item !== '' && ! in_array($item, $photos, true)) {
                    $photos[] = $item;
                }
            }
        }

        return $photos;
    }
}
