<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class AccountProfileService
{
    public function storeAvatar(User $user, UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $filename = sprintf('avatars/user-%d-%s-%s.%s', $user->id, now()->format('YmdHis'), Str::lower(Str::random(5)), $ext);

        Storage::disk('public')->putFileAs('avatars', $file, basename($filename));

        if (filled($user->avatar) && str_starts_with((string) $user->avatar, 'avatars/') && Storage::disk('public')->exists((string) $user->avatar)) {
            Storage::disk('public')->delete((string) $user->avatar);
        }

        $user->update(['avatar' => $filename]);

        return $filename;
    }

    /**
     * @return Collection<int, array{id: string, device: string, is_mobile: bool, ip: string, is_current: bool, last_active: string}>
     */
    public function activeSessions(User $user, string $currentSessionId): Collection
    {
        if (config('session.driver') !== 'database' || ! Schema::hasTable('sessions')) {
            return collect();
        }

        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $row) use ($currentSessionId): array {
                $ua = (string) ($row->user_agent ?? '');
                $isMobile = str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone');

                $browser = match (true) {
                    str_contains($ua, 'Edg') => 'Edge',
                    str_contains($ua, 'Chrome') => 'Chrome',
                    str_contains($ua, 'Safari') => 'Safari',
                    str_contains($ua, 'Firefox') => 'Firefox',
                    default => 'Browser',
                };

                $os = match (true) {
                    str_contains($ua, 'Windows') => 'Windows',
                    str_contains($ua, 'Android') => 'Android',
                    str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iPhone / iOS',
                    str_contains($ua, 'Mac') => 'macOS',
                    str_contains($ua, 'Linux') => 'Linux',
                    default => 'Perangkat Lain',
                };

                return [
                    'id' => (string) $row->id,
                    'device' => "{$browser} di {$os}",
                    'is_mobile' => $isMobile,
                    'ip' => (string) ($row->ip_address ?? '-'),
                    'is_current' => (string) $row->id === $currentSessionId,
                    'last_active' => Carbon::createFromTimestamp((int) $row->last_activity)->diffForHumans(),
                ];
            });
    }

    public function destroySession(User $user, string $currentSessionId, ?string $sessionId = null): string
    {
        if (config('session.driver') !== 'database' || ! Schema::hasTable('sessions')) {
            return 'Pengelolaan sesi perangkat lain hanya tersedia pada driver database.';
        }

        if ($sessionId === null) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();

            return 'Semua sesi pada perangkat lain telah diakhiri.';
        }

        if ($sessionId === $currentSessionId) {
            return 'Tidak dapat mengakhiri sesi yang sedang digunakan saat ini.';
        }

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', $sessionId)
            ->delete();

        return 'Sesi perangkat berhasil diakhiri.';
    }

    /**
     * @return Collection<int, Activity>
     */
    public function recentActivities(User $user, int $limit = 15): Collection
    {
        return Activity::query()
            ->where('causer_id', $user->id)
            ->where('causer_type', $user->getMorphClass())
            ->latest()
            ->take($limit)
            ->get();
    }
}
