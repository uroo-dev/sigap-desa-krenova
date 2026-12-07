<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\UpdatePasswordRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * FR-PRO-04 — Halaman ubah kata sandi & manajemen sesi aktif.
     */
    public function edit(Request $request): View
    {
        $user = Auth::user();
        $currentSessionId = $request->session()->getId();

        $sessions = collect();
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            $sessions = DB::table('sessions')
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

        return view('masyarakat.profil.password', [
            'user' => $user,
            'sessions' => $sessions,
        ]);
    }

    /**
     * FR-PRO-04 — Ubah kata sandi dan keluar dari sesi lain setelah berhasil.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        Auth::logoutOtherDevices($user->id);

        activity('profil_masyarakat')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Warga mengubah kata sandi akun.');

        return redirect()
            ->route('masyarakat.profil.password')
            ->with('success', 'Kata sandi berhasil diubah dan sesi lain telah dikeluarkan.');
    }

    /**
     * Akhiri satu sesi perangkat lain atau seluruh sesi lain yang aktif.
     */
    public function destroySession(Request $request, ?string $sessionId = null): RedirectResponse
    {
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            $currentId = $request->session()->getId();

            $query = DB::table('sessions')
                ->where('user_id', Auth::id())
                ->where('id', '!=', $currentId);

            if ($sessionId !== null) {
                $query->where('id', $sessionId);
            }

            $query->delete();
        }

        return redirect()
            ->route('masyarakat.profil.password')
            ->with('success', $sessionId ? 'Sesi perangkat berhasil diakhiri.' : 'Semua sesi perangkat lain berhasil diakhiri.');
    }
}
