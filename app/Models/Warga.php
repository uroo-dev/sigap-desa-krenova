<?php

namespace App\Models;

use App\Support\SiakStandards;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Warga extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'warga';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('warga')
            ->logFillable()
            ->logExcept(['nik', 'nik_hash'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'user_id',
        'keluarga_id',
        'rt_id',
        'nik',
        'nik_hash',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'tempat_lahir',
        'agama',
        'pekerjaan',
        'pendidikan',
        'status_perkawinan',
        'status_keluarga',
        'status_kependudukan',
        'golongan_darah',
        'kewarganegaraan',
        'no_akta_lahir',
        'no_akta_nikah',
        'alamat',
        'no_hp',
        'foto_ktp',
        'disabilitas',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status_keluarga' => 'kepala_keluarga',
        'status_kependudukan' => 'aktif',
        'kewarganegaraan' => 'WNI',
    ];

    protected $hidden = [
        'nik',
        'nik_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'tanggal_lahir' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Simpan hash SHA-256 NIK agar validasi keunikan dan pencarian tetap berjalan aman
        static::saving(function (self $warga): void {
            if ($warga->isDirty('nik') && filled($warga->nik)) {
                $warga->nik_hash = hash('sha256', (string) $warga->nik);
            }
        });

        // Sinkronkan kepala_warga_id pada Kartu Keluarga secara otomatis
        static::saved(function (self $warga): void {
            if ($warga->keluarga_id && $warga->status_keluarga === 'kepala_keluarga') {
                Keluarga::whereKey($warga->keluarga_id)
                    ->whereNull('kepala_warga_id')
                    ->update(['kepala_warga_id' => $warga->id]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'rt_id');
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiWarga::class, 'warga_id')->latest('tanggal');
    }

    public function aparatur(): HasOne
    {
        return $this->hasOne(AparaturDesa::class, 'warga_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_kependudukan', 'aktif');
    }

    public function getStatusKeluargaLabelAttribute(): string
    {
        return SiakStandards::statusKeluargaLabel($this->status_keluarga);
    }

    public function getStatusKependudukanLabelAttribute(): string
    {
        return SiakStandards::statusKependudukanLabel($this->status_kependudukan);
    }

    public function getMaskedNikAttribute(): string
    {
        $nik = (string) ($this->nik ?? '');
        if ($nik === '') {
            return '•••• •••• ••••';
        }

        return '•••• •••• '.substr($nik, -4);
    }
}
