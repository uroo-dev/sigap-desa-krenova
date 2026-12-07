<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class WargaRtController extends Controller
{
    use InteractsWithRtScope;

    public function index(Request $request): View
    {
        $rtId = $this->currentRtId();
        $activeTab = $request->query('tab') === 'keluarga' ? 'keluarga' : 'warga';
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $warga = null;
        $keluarga = null;

        if ($activeTab === 'keluarga') {
            $keluarga = Keluarga::query()
                ->with(['kepalaKeluarga', 'anggota'])
                ->withCount('anggota')
                ->where('rt_id', $rtId)
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('alamat', 'like', '%'.$search.'%')
                            ->orWhereHas('kepalaKeluarga', fn ($k) => $k->where('nama_lengkap', 'like', '%'.$search.'%'))
                            ->orWhereHas('anggota', fn ($a) => $a->where('nama_lengkap', 'like', '%'.$search.'%'));
                    });
                })
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();
        } else {
            $warga = Warga::query()
                ->with(['keluarga', 'rt'])
                ->where('rt_id', $rtId)
                ->when($search !== '', fn ($q) => $q->where('nama_lengkap', 'like', '%'.$search.'%'))
                ->when(in_array($status, ['aktif', 'pindah', 'wafat'], true), fn ($q) => $q->where('status_kependudukan', $status))
                ->orderBy('nama_lengkap')
                ->paginate(15)
                ->withQueryString();
        }

        return view('rt.warga.index', [
            'activeTab' => $activeTab,
            'warga' => $warga,
            'keluarga' => $keluarga,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Warga $warga): View
    {
        $this->ensureOwnedByCurrentRt($warga->rt_id);
        $this->authorize('view', $warga);

        $warga->load(['rt', 'keluarga.anggota', 'mutasi.user']);

        $perubahanLogs = Activity::query()
            ->where('subject_type', Warga::class)
            ->where('subject_id', $warga->id)
            ->where('log_name', 'rt_perubahan_data')
            ->with('causer')
            ->latest()
            ->get();

        return view('rt.warga.show', [
            'warga' => $warga,
            'perubahanLogs' => $perubahanLogs,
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

    public function storePerubahan(Request $request, Warga $warga): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($warga->rt_id);
        $this->authorize('view', $warga);

        $bidangLabels = [
            'nama_lengkap' => 'Nama Lengkap',
            'alamat' => 'Alamat Domisili',
            'pekerjaan' => 'Pekerjaan',
            'agama' => 'Agama',
            'status_keluarga' => 'Status dalam Keluarga',
            'lainnya' => 'Data Kependudukan Lainnya',
        ];

        $validated = $request->validate([
            'bidang' => ['required', 'in:nama_lengkap,alamat,pekerjaan,agama,status_keluarga,lainnya'],
            'nilai_baru' => ['required', 'string', 'min:2', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nilai_baru.required' => 'Usulan data baru wajib diisi.',
            'nilai_baru.min' => 'Usulan data baru minimal 2 karakter.',
        ]);

        $bidangNama = $bidangLabels[$validated['bidang']] ?? $validated['bidang'];
        $catatan = "Ketua RT mengajukan perubahan {$bidangNama} untuk {$warga->nama_lengkap} menjadi \"{$validated['nilai_baru']}\".";
        if (filled($validated['keterangan'] ?? null)) {
            $catatan .= ' Alasan: '.$validated['keterangan'];
        }

        activity('rt_perubahan_data')
            ->performedOn($warga)
            ->causedBy(Auth::user())
            ->withProperties([
                'bidang' => $validated['bidang'],
                'bidang_label' => $bidangNama,
                'nilai_baru' => $validated['nilai_baru'],
                'keterangan' => $validated['keterangan'] ?? null,
            ])
            ->log($catatan);

        $this->notifyAdmins(
            'Pengajuan Perubahan Data Penduduk RT',
            $catatan,
            'warning',
            route('admin.masyarakat.warga.edit', $warga)
        );

        $this->notifyKepalaDesa(
            'Pengajuan Perubahan Data Penduduk RT',
            $catatan,
            'info',
            route('kades.masyarakat.show', $warga)
        );

        return redirect()
            ->route('rt.warga.show', $warga)
            ->with('success', 'Pengajuan perubahan data penduduk berhasil dikirim ke Admin & Kepala Desa.');
    }
}
