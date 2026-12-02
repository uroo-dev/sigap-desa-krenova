<?php

namespace App\Http\Controllers\Rt;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\Laporan;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PeninjauanRtController extends Controller
{
    use InteractsWithRtScope;

    public function index(): View
    {
        $rtId = $this->currentRtId();

        $laporan = Laporan::query()
            ->with(['kategori', 'user'])
            ->where('rt_id', $rtId)
            ->where('status', LaporanStatus::DITINJAU_ULANG->value)
            ->latest()
            ->paginate(15);

        return view('rt.peninjauan.index', [
            'laporan' => $laporan,
        ]);
    }

    public function proses(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        if ($laporan->status !== LaporanStatus::DITINJAU_ULANG) {
            return back()->with('error', 'Laporan ini tidak sedang menunggu peninjauan ulang.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', 'in:terima,teruskan'],
            'catatan' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'catatan.required' => 'Catatan tindak lanjut peninjauan wajib diisi.',
            'catatan.min' => 'Catatan minimal 10 karakter.',
        ]);

        if ($validated['keputusan'] === 'terima') {
            $laporan->update([
                'status' => LaporanStatus::BARU,
                'catatan_rt' => $validated['catatan'],
            ]);

            activity('rt_peninjauan')
                ->performedOn($laporan)
                ->causedBy(Auth::user())
                ->withProperties(['nomor_laporan' => $laporan->nomor_laporan, 'keputusan' => 'terima'])
                ->log("RT menerima peninjauan ulang laporan {$laporan->nomor_laporan} untuk verifikasi ulang.");

            if ($laporan->user_id) {
                Notifikasi::create([
                    'user_id' => $laporan->user_id,
                    'judul' => 'Peninjauan Ulang Diterima RT',
                    'pesan' => "Ketua RT menerima peninjauan ulang {$laporan->nomor_laporan}: {$validated['catatan']}",
                    'tipe' => 'success',
                    'url' => route('publik.laporan.detail', $laporan),
                ]);
            }

            $this->clearRtSidebarCache();

            return redirect()
                ->route('rt.laporan.show', $laporan)
                ->with('success', 'Laporan dikembalikan ke antrean verifikasi lapangan RT.');
        }

        $laporan->update([
            'status' => LaporanStatus::DIAJUKAN_KE_KADES,
            'catatan_rt' => $validated['catatan'],
            'rekomendasi_kades' => $validated['catatan'],
        ]);

        activity('rt_peninjauan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan, 'keputusan' => 'teruskan'])
            ->log("RT meneruskan peninjauan ulang laporan {$laporan->nomor_laporan} ke Kepala Desa.");

        if ($laporan->user_id) {
            Notifikasi::create([
                'user_id' => $laporan->user_id,
                'judul' => 'Peninjauan Ulang Diteruskan ke Kades',
                'pesan' => "Peninjauan ulang {$laporan->nomor_laporan} diteruskan Ketua RT ke Kepala Desa.",
                'tipe' => 'info',
                'url' => route('publik.laporan.detail', $laporan),
            ]);
        }

        $this->notifyKepalaDesa(
            'Peninjauan Ulang Diteruskan RT',
            "Ketua RT meneruskan laporan {$laporan->nomor_laporan} ({$laporan->judul}) kepada Kepala Desa.",
            'warning',
            route('kades.laporan.show', $laporan)
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.peninjauan.index')
            ->with('success', 'Peninjauan ulang diteruskan kepada Kepala Desa.');
    }
}
