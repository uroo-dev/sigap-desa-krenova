<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class PengumumanDesa extends Model
{
    use LogsActivity;

    protected $table = 'pengumuman_desa';

    protected $fillable = [
        'judul',
        'isi',
        'tipe',
        'rt_id',
        'published_by',
        'published_at',
        'expires_at',
        'is_active',
    ];

    protected $attributes = [
        'tipe' => 'rt',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pengumuman_desa')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'rt_id');
    }

    /**
     * Hanya pengumuman yang aktif dan dalam jendela waktu publikasi.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            });
    }

    /**
     * Pengumuman untuk seluruh masyarakat (tipe 'semua').
     */
    public function scopeSemua(Builder $query): Builder
    {
        return $query->where('tipe', 'semua');
    }

    /**
     * Pengumuman untuk RT tertentu (atau semua jika tipe 'semua').
     */
    public function scopeUntukRT(Builder $query, ?int $rtId): Builder
    {
        return $query->where(function (Builder $q) use ($rtId): void {
            $q->where('tipe', 'semua')
                ->orWhere(function (Builder $qq) use ($rtId): void {
                    $qq->where('tipe', 'rt')->where('rt_id', $rtId);
                });
        });
    }
}
