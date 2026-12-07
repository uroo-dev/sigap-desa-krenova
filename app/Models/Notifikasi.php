<?php

namespace App\Models;

use App\Services\FirebaseCloudMessagingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Throwable;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected static function booted(): void
    {
        static::created(function (Notifikasi $notifikasi): void {
            if (! config('services.firebase.enabled') || ! $notifikasi->user_id) {
                return;
            }

            try {
                $fcm = app(FirebaseCloudMessagingService::class);
                if (! $fcm->isConfigured()) {
                    return;
                }

                $fcm->sendToUser(
                    (int) $notifikasi->user_id,
                    (string) $notifikasi->judul,
                    (string) $notifikasi->pesan,
                    [
                        'notifikasi_id' => (string) $notifikasi->id,
                        'tipe' => (string) ($notifikasi->tipe ?? 'info'),
                        'tag' => 'sigap-notif-'.$notifikasi->id,
                    ],
                    $notifikasi->url ? (string) $notifikasi->url : url('/dashboard')
                );
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim FCM saat Notifikasi::created', [
                    'notifikasi_id' => $notifikasi->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    protected $fillable = [
        'user_id',
        'judul',
        'pesan',
        'tipe',
        'url',
        'read_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipe' => 'info',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
