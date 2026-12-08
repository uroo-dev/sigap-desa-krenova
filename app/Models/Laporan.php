<?php

namespace App\Models;

use App\Enums\LaporanStatus;
use Illuminate\Database\Eloquent\Builder;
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
        'poin_laporan',
        'ai_verified',
        'ai_urgensi',
        'ai_skor_urgensi',
        'ai_ringkasan',
        'ai_analyzed_at',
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
        'poin_laporan' => 1,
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
            'poin_laporan' => 'integer',
            'ai_verified' => 'boolean',
            'ai_skor_urgensi' => 'integer',
            'ai_analyzed_at' => 'datetime',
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

    public function pendukung(): HasMany
    {
        return $this->hasMany(LaporanPendukung::class, 'laporan_id')->latest();
    }

    /**
     * Semua laporan yang diajukan oleh user (baik sebagai pelapor awal maupun pendukung di titik yang sama).
     */
    public function scopeForReporter(Builder $query, int $userId): Builder
    {
        return $query->where(static function (Builder $sub) use ($userId): void {
            $sub->where('user_id', $userId)
                ->orWhereHas('pendukung', static fn (Builder $p) => $p->where('user_id', $userId));
        });
    }

    public function isReportedBy(int $userId): bool
    {
        if ((int) $this->user_id === $userId) {
            return true;
        }

        if ($this->relationLoaded('pendukung')) {
            return $this->pendukung->contains(fn (LaporanPendukung $p): bool => (int) $p->user_id === $userId);
        }

        return $this->pendukung()->where('user_id', $userId)->exists();
    }

    /**
     * Daftar ID user unik seluruh pelapor yang tergabung dalam titik laporan ini.
     *
     * @return list<int>
     */
    public function allReporterUserIds(): array
    {
        $ids = [];
        if ($this->user_id) {
            $ids[] = (int) $this->user_id;
        }

        $supporterIds = $this->relationLoaded('pendukung')
            ? $this->pendukung->pluck('user_id')->all()
            : $this->pendukung()->pluck('user_id')->all();

        foreach ($supporterIds as $id) {
            if ($id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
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
