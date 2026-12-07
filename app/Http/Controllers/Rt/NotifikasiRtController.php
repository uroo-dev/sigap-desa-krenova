<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotifikasiRtController extends Controller
{
    use InteractsWithRtScope;

    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifikasi = Notifikasi::query()
            ->where('user_id', Auth::id())
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $unreadCount = Notifikasi::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->count();

        return view('rt.notifikasi.index', [
            'notifikasi' => $notifikasi,
            'filter' => $filter,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function show(Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) Auth::id(), 403);

        if ($notifikasi->read_at === null) {
            $notifikasi->update(['read_at' => now()]);
        }

        $this->clearRtSidebarCache();

        if (filled($notifikasi->url) && (str_starts_with((string) $notifikasi->url, '/') || str_starts_with((string) $notifikasi->url, url('/')))) {
            return redirect((string) $notifikasi->url);
        }

        return redirect()
            ->route('rt.notifikasi.index')
            ->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markRead(Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) Auth::id(), 403);

        if ($notifikasi->read_at === null) {
            $notifikasi->update(['read_at' => now()]);
        }

        $this->clearRtSidebarCache();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(): RedirectResponse
    {
        Notifikasi::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->clearRtSidebarCache();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function destroy(Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) Auth::id(), 403);

        $notifikasi->delete();
        $this->clearRtSidebarCache();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }
}
