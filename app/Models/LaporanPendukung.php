<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPendukung extends Model
{
    protected $table = 'laporan_pendukung';

    protected $fillable = [
        'laporan_id',
        'user_id',
        'judul',
        'deskripsi',
        'latitude',
        'longitude',
        'alamat_lokasi',
        'foto',
        'jarak_meter',
        'catatan_ai',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'jarak_meter' => 'integer',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'laporan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
