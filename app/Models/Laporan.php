<?php

namespace App\Models;

use App\Enums\LaporanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Laporan extends Model
{
    use LogsActivity, SoftDeletes;

    protected $table = 'laporan';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('laporan')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'nomor_laporan',
        'user_id',
        'kategori_id',
        'rt_id',
        'judul',
        'deskripsi',
        'latitude',
        'longitude',
        'alamat_lokasi',
        'foto',
        'prioritas',
        'status',
        'catatan_rt',
        'jalur_penanganan',
        'foto_verifikasi',
        'rekomendasi_kades',
        'urgensi',
        'foto_sebelum',
        'foto_sesudah',
        'catatan_penyelesaian',
        'catatan_kades',
        'instruksi_penanggung_jawab',
        'instruksi_target_selesai',
        'alasan_peninjauan',
        'bukti_peninjauan',
        'catatan_validasi',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'prioritas' => 'sedang',
        'status' => LaporanStatus::BARU->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LaporanStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'foto_verifikasi' => 'array',
            'instruksi_target_selesai' => 'date',
        ];
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LaporanProgress::class, 'laporan_id')->latest();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriLaporan::class, 'kategori_id');
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'rt_id');
    }

    /**
     * URL foto laporan utama (atau foto progres/verifikasi pertama) di storage publik.
     */
    public function resolvedFotoUrl(): ?string
    {
        $candidates = [$this->foto];
        if (is_array($this->foto_verifikasi) && count($this->foto_verifikasi) > 0) {
            $candidates[] = $this->foto_verifikasi[0];
        }
        $candidates[] = $this->foto_sebelum;
        $candidates[] = $this->foto_sesudah;

        foreach ($candidates as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }
            $normalized = ltrim($path, '/');
            if (Storage::disk('public')->exists($normalized)) {
                return Storage::disk('public')->url($normalized);
            }
            if (str_starts_with($normalized, 'images/') && is_file(public_path($normalized))) {
                return asset($normalized);
            }
        }

        return null;
    }
}
