<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Wilayah extends Model
{
    use LogsActivity;

    protected $table = 'wilayah';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('wilayah')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'parent_id',
        'dusun_id',
        'tipe',
        'nama',
        'kode',
        'kepala_user_id',
        'nama_ketua',
        'luas_ha',
        'keterangan',
        'geojson',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'geojson' => 'array',
            'luas_ha' => 'float',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dusun_id');
    }

    public function kepalaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kepala_user_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function fasilitas(): HasMany
    {
        return $this->hasMany(FasilitasDesa::class, 'rt_id');
    }

    public function aparatur(): HasMany
    {
        return $this->hasMany(AparaturDesa::class, 'wilayah_id');
    }

    public function warga(): HasMany
    {
        return $this->hasMany(Warga::class, 'rt_id');
    }

    public function keluarga(): HasMany
    {
        return $this->hasMany(Keluarga::class, 'rt_id');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'rt_id');
    }

    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'rt_id');
    }

    public function scopeRt(Builder $query): Builder
    {
        return $query->where('tipe', 'rt');
    }

    /**
     * Cek apakah wilayah masih terhubung ke sub-wilayah atau data warga/layanan.
     */
    public function hasBlockingRelations(): bool
    {
        return $this->children()->exists()
            || $this->warga()->exists()
            || $this->keluarga()->exists()
            || $this->laporan()->exists()
            || $this->surat()->exists()
            || $this->fasilitas()->exists()
            || $this->aparatur()->exists();
    }

    public static function expectedParentTipe(string $tipe): ?string
    {
        return match ($tipe) {
            'dusun' => 'desa',
            'rw' => 'dusun',
            'rt' => 'rw',
            default => null,
        };
    }

    /**
     * Validasi kecocokan hierarki parent wilayah: Dusun->Desa, RW->Dusun, RT->RW.
     */
    public static function validateParentHierarchy(?int $parentId, string $tipe): ?string
    {
        $expectedParent = self::expectedParentTipe($tipe);

        if ($tipe === 'desa' && $parentId !== null) {
            return 'Wilayah bertipe Desa tidak boleh memiliki induk.';
        }

        if ($parentId === null || $expectedParent === null) {
            return null;
        }

        $parent = self::find($parentId);
        if (! $parent) {
            return 'Wilayah induk yang dipilih tidak ditemukan.';
        }

        if ($parent->tipe !== $expectedParent) {
            return sprintf(
                'Wilayah bertipe %s hanya boleh menginduk ke %s (bukan %s).',
                strtoupper($tipe),
                strtoupper($expectedParent),
                strtoupper((string) $parent->tipe)
            );
        }

        return null;
    }

    /**
     * Otomatis tentukan dusun_id terdenormalisasi untuk RW/RT dari parent.
     */
    public static function resolveDusunId(?int $parentId, string $tipe): ?int
    {
        if ($parentId === null) {
            return null;
        }

        $parent = self::find($parentId);
        if (! $parent) {
            return null;
        }

        if ($tipe === 'rw' && $parent->tipe === 'dusun') {
            return $parent->id;
        }

        if ($tipe === 'rt') {
            if ($parent->tipe === 'rw') {
                return $parent->dusun_id ?? ($parent->parent?->tipe === 'dusun' ? $parent->parent_id : null);
            }

            if ($parent->tipe === 'dusun') {
                return $parent->id;
            }
        }

        return null;
    }

    /**
     * Kembalikan semua ID wilayah RT turunan (untuk perhitungan agregat penduduk/KK di level Desa/Dusun/RW/RT).
     *
     * @return list<int>
     */
    public function descendantRtIds(): array
    {
        if ($this->tipe === 'rt') {
            return [$this->id];
        }

        if ($this->tipe === 'rw') {
            return $this->children()->where('tipe', 'rt')->pluck('id')->all();
        }

        if ($this->tipe === 'dusun') {
            $rwIds = $this->children()->where('tipe', 'rw')->pluck('id');

            return self::where('tipe', 'rt')
                ->where(function (Builder $q) use ($rwIds): void {
                    $q->whereIn('parent_id', $rwIds)->orWhere('dusun_id', $this->id);
                })
                ->pluck('id')
                ->all();
        }

        return self::where('tipe', 'rt')->pluck('id')->all();
    }

    /**
     * Validasi & ekstrak geometri GeoJSON bertipe Polygon atau MultiPolygon.
     *
     * @return array<string, mixed>|null
     */
    public static function extractValidPolygonGeometry(?string $rawJson): ?array
    {
        if (blank($rawJson)) {
            return null;
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return null;
        }

        if (($decoded['type'] ?? null) === 'Feature' && is_array($decoded['geometry'] ?? null)) {
            $decoded = $decoded['geometry'];
        } elseif (($decoded['type'] ?? null) === 'FeatureCollection' && is_array($decoded['features'][0]['geometry'] ?? null)) {
            $decoded = $decoded['features'][0]['geometry'];
        }

        $type = $decoded['type'] ?? null;
        $coordinates = $decoded['coordinates'] ?? null;

        if (! in_array($type, ['Polygon', 'MultiPolygon'], true) || ! is_array($coordinates) || empty($coordinates)) {
            return null;
        }

        return [
            'type' => $type,
            'coordinates' => $coordinates,
        ];
    }

    /**
     * Ambil seluruh batas wilayah GIS (Desa, Dusun, RW, RT) yang sudah ditetapkan Admin.
     *
     * @return list<array{id: int, nama: string, tipe: string, kode: string|null, geojson: array<string, mixed>}>
     */
    public static function gisBoundaryFeatures(): array
    {
        return self::query()
            ->whereNotNull('geojson')
            ->orderByRaw("CASE tipe WHEN 'desa' THEN 1 WHEN 'dusun' THEN 2 WHEN 'rw' THEN 3 WHEN 'rt' THEN 4 ELSE 5 END")
            ->orderBy('nama')
            ->get(['id', 'nama', 'tipe', 'kode', 'geojson'])
            ->map(fn (self $w): array => [
                'id' => $w->id,
                'nama' => $w->nama,
                'tipe' => (string) $w->tipe,
                'kode' => $w->kode,
                'geojson' => $w->geojson,
            ])
            ->values()
            ->all();
    }
}
