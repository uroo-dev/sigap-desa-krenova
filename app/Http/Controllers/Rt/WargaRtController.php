<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\MutasiWarga;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WargaRtController extends Controller
{
    use InteractsWithRtScope;

    public function index(Request $request): View
    {
        $rtId = $this->currentRtId();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $warga = Warga::query()
            ->with(['keluarga', 'rt'])
            ->where('rt_id', $rtId)
            ->when($search !== '', fn ($q) => $q->where('nama_lengkap', 'like', '%'.$search.'%'))
            ->when(in_array($status, ['aktif', 'pindah', 'wafat'], true), fn ($q) => $q->where('status_kependudukan', $status))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('rt.warga.index', [
            'warga' => $warga,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Request $request, Warga $warga): View
    {
        $this->ensureOwnedByCurrentRt($warga->rt_id);
        $this->authorize('view', $warga);

        $warga->load(['rt', 'keluarga.anggota', 'mutasi.user']);

        activity('akses_nik')
            ->performedOn($warga)
            ->causedBy(Auth::user())
            ->withProperties([
                'user_id' => Auth::id(),
                'role' => 'ketua_rt',
                'rt_id' => $warga->rt_id,
                'ip_address' => $request->ip(),
            ])
            ->log('Ketua RT melihat NIK lengkap warga');

        return view('rt.warga.show', [
            'warga' => $warga,
        ]);
    }

    public function storeMutasi(Request $request, Warga $warga): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($warga->rt_id);
        $this->authorize('view', $warga);

        $validated = $request->validate([
            'tipe' => ['required', 'in:lahir,wafat,pindah_masuk,pindah_keluar'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        MutasiWarga::create([
            'warga_id' => $warga->id,
            'tipe' => $validated['tipe'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => $validated['keterangan'] ?? null,
            'user_id' => Auth::id(),
        ]);

        activity('rt_mutasi')
            ->performedOn($warga)
            ->causedBy(Auth::user())
            ->withProperties(['tipe' => $validated['tipe'], 'tanggal' => $validated['tanggal']])
            ->log("Ketua RT mencatat mutasi {$validated['tipe']} untuk {$warga->nama_lengkap}.");

        $this->notifyKepalaDesa(
            'Usulan Mutasi Data Warga RT',
            "Ketua RT mencatat mutasi ({$validated['tipe']}) atas nama {$warga->nama_lengkap}.",
            'info',
            route('kades.masyarakat.show', $warga)
        );

        return redirect()
            ->route('rt.warga.show', $warga)
            ->with('success', 'Catatan mutasi kependudukan warga berhasil disimpan.');
    }
}
