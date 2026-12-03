<?php

namespace App\Models;

use App\Enums\JabatanAparatur;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AparaturDesa extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'aparatur_desa';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('aparatur_desa')
            ->logFillable()
            ->logExcept(['nik_hash'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'user_id',
        'warga_id',
        'wilayah_id',
        'parent_id',
        'nama_lengkap',
        'jabatan',
        'nip',
        'nik_hash',
        'no_hp',
        'email',
        'foto',
        'masa_jabatan_mulai',
        'masa_jabatan_selesai',
        'sk_pengangkatan',
        'status',
        'keterangan',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jabatan' => JabatanAparatur::class,
            'masa_jabatan_mulai' => 'date',
            'masa_jabatan_selesai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(Warga::class);
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function getJabatanLabelAttribute(): string
    {
        return $this->jabatan instanceof JabatanAparatur
            ? $this->jabatan->label()
            : (JabatanAparatur::tryFrom((string) $this->jabatan)?->label() ?? ucfirst(str_replace('_', ' ', (string) $this->jabatan)));
    }
}
