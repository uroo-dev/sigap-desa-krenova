<?php

namespace App\Http\Controllers\Rt\Concerns;

use App\Enums\RoleName;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

trait InteractsWithRtScope
{
    /**
     * Pastikan akun Ketua RT memiliki rt_id aktif.
     */
    protected function currentRtId(): int
    {
        $rtId = Auth::user()?->rt_id;
        abort_if($rtId === null, 403, 'Akun Ketua RT belum terhubung ke wilayah RT.');

        return (int) $rtId;
    }

    /**
     * Pastikan entitas berasal dari RT Ketua RT yang sedang login (return 404 untuk isolasi).
     */
    protected function ensureOwnedByCurrentRt(?int $entityRtId): void
    {
        $rtId = Auth::user()?->rt_id;
        abort_unless($rtId !== null && $entityRtId === (int) $rtId, 404);
    }

    /**
     * Bersihkan cache badge sidebar seluruh Ketua RT di wilayah yang sama atau user aktif.
     */
    protected function clearRtSidebarCache(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        Cache::forget('rt_sidebar_counts_'.$user->id);

        if ($user->rt_id !== null) {
            User::role(RoleName::KETUA_RT->value)
                ->where('rt_id', $user->rt_id)
                ->pluck('id')
                ->each(static fn (int $id) => Cache::forget('rt_sidebar_counts_'.$id));
        }
    }

    /**
     * Kirim notifikasi ke semua Kepala Desa aktif.
     */
    protected function notifyKepalaDesa(string $judul, string $pesan, string $tipe, string $url): void
    {
        User::role(RoleName::KEPALA_DESA->value)
            ->where('is_active', true)
            ->get()
            ->each(static function (User $kades) use ($judul, $pesan, $tipe, $url): void {
                Notifikasi::create([
                    'user_id' => $kades->id,
                    'judul' => $judul,
                    'pesan' => $pesan,
                    'tipe' => $tipe,
                    'url' => $url,
                ]);
                Cache::forget('kades_sidebar_counts_'.$kades->id);
            });
    }

    /**
     * Kirim notifikasi ke semua Admin aktif.
     */
    protected function notifyAdmins(string $judul, string $pesan, string $tipe, string $url): void
    {
        User::role(RoleName::ADMIN->value)
            ->where('is_active', true)
            ->get()
            ->each(static function (User $admin) use ($judul, $pesan, $tipe, $url): void {
                Notifikasi::create([
                    'user_id' => $admin->id,
                    'judul' => $judul,
                    'pesan' => $pesan,
                    'tipe' => $tipe,
                    'url' => $url,
                ]);
            });
    }
}
