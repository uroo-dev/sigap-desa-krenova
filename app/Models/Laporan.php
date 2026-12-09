<?php

namespace App\Models;

use App\Enums\LaporanStatus;
use App\Enums\PrioritasLaporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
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
        'peringkat_prioritas',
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
            'peringkat_prioritas' => 'integer',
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

    public function scopeOrderByPrioritasDanPeringkat(Builder $query): Builder
    {
        return $query
            ->orderByRaw("CASE prioritas WHEN 'tinggi' THEN 1 WHEN 'sedang' THEN 2 ELSE 3 END ASC")
            ->orderByRaw('CASE WHEN peringkat_prioritas IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('peringkat_prioritas')
            ->latest('id');
    }

    public function prioritasEnum(): PrioritasLaporan
    {
        return PrioritasLaporan::tryFrom((string) $this->prioritas) ?? PrioritasLaporan::SEDANG;
    }

    public function prioritasBadgeLabel(): string
    {
        $label = 'Prioritas '.$this->prioritasEnum()->label();

        return $this->peringkat_prioritas
            ? "Peringkat #{$this->peringkat_prioritas} · {$this->prioritasEnum()->label()}"
            : $label;
    }

    public function isEditableByRtForPrioritas(): bool
    {
        return match ($this->status) {
            LaporanStatus::BARU, LaporanStatus::DITINJAU_ULANG => true,
            LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::DALAM_PROSES => $this->jalur_penanganan !== 'kades',
            default => false,
        };
    }

    public function isEditableByKadesForPrioritas(): bool
    {
        return match ($this->status) {
            LaporanStatus::DIAJUKAN_KE_KADES,
            LaporanStatus::DIINSTRUKSIKAN,
            LaporanStatus::SELESAI_RT => true,
            LaporanStatus::DALAM_PROSES,
            LaporanStatus::DITINJAU_ULANG => $this->jalur_penanganan === 'kades',
            default => false,
        };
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
     * Ambil 1–3 path foto bawaan dari laporan warga untuk pengisian otomatis foto cek lapangan RT.
     *
     * @return list<string>
     */
    public function defaultVerifikasiFotoPaths(int $limit = 3): array
    {
        $paths = [];
        $pushPath = static function (mixed $candidate) use (&$paths): void {
            if (! is_string($candidate)) {
                return;
            }
            $trimmed = ltrim(trim($candidate), '/');
            if ($trimmed !== '' && ! in_array($trimmed, $paths, true)) {
                $paths[] = $trimmed;
            }
        };

        $pushPath($this->foto);

        if ($this->exists && count($paths) < $limit) {
            $lampiranLogs = Activity::query()
                ->where('subject_type', self::class)
                ->where('subject_id', $this->id)
                ->where('log_name', 'laporan_lampiran')
                ->orderBy('id')
                ->get();

            foreach ($lampiranLogs as $log) {
                $extraPaths = data_get($log->properties, 'foto_paths', []);
                if (is_array($extraPaths)) {
                    foreach ($extraPaths as $p) {
                        $pushPath($p);
                    }
                }
            }
        }

        return array_slice($paths, 0, max(1, $limit));
    }

    /**
     * Resolusi URL publik dari path relatif foto di disk public atau folder public/images.
     */
    public static function resolvePublicPathUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $normalized = ltrim(trim($path), '/');
        if (Storage::disk('public')->exists($normalized)) {
            return Storage::disk('public')->url($normalized);
        }
        if (str_starts_with($normalized, 'images/') && is_file(public_path($normalized))) {
            return asset($normalized);
        }

        return null;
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
            $url = self::resolvePublicPathUrl(is_string($path) ? $path : null);
            if ($url !== null) {
                return $url;
            }
        }

        return null;
    }
}
