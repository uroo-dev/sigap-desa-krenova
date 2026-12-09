<?php

namespace App\Http\Controllers\Rt;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\LaporanProgress;
use App\Models\Notifikasi;
use App\Services\LaporanPrioritasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class LaporanRtController extends Controller
{
    use InteractsWithRtScope;

    public function __construct(
        private readonly LaporanPrioritasService $prioritasService,
    ) {}

    public function index(Request $request): View
    {
        $rtId = $this->currentRtId();
        $activeTab = (string) $request->query('tab', $request->filled('status') ? 'semua' : 'baru');

        if ($request->query('status') === 'dalam_proses') {
            $activeTab = 'dalam_proses';
        }

        $query = Laporan::query()
            ->with(['kategori', 'user'])
            ->where('rt_id', $rtId)
            ->when($request->filled('kategori_id'), fn ($q) => $q->where('kategori_id', $request->integer('kategori_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()));

        match ($activeTab) {
            'baru' => $query->where('status', LaporanStatus::BARU->value),
            'diverifikasi' => $query->where('status', LaporanStatus::DIVERIFIKASI_RT->value),
            'dalam_proses' => $query->where(static function ($q): void {
                $q->where('status', LaporanStatus::DALAM_PROSES->value)
                    ->orWhere(static function ($sub): void {
                        $sub->where('status', LaporanStatus::DIVERIFIKASI_RT->value)
                            ->where('jalur_penanganan', 'mandiri');
                    });
            }),
            'ajukan' => $query->where(static function ($q): void {
                $q->whereIn('status', [
                    LaporanStatus::DIAJUKAN_KE_KADES->value,
                    LaporanStatus::DIINSTRUKSIKAN->value,
                ])->orWhere(static function ($sub): void {
                    $sub->where('status', LaporanStatus::DIVERIFIKASI_RT->value)
                        ->where('jalur_penanganan', 'kades');
                });
            }),
            'selesai' => $query->whereIn('status', [
                LaporanStatus::SELESAI_RT->value,
                LaporanStatus::DIVALIDASI_KADES->value,
            ]),
            default => null,
        };

        $laporan = $query->orderByPrioritasDanPeringkat()->paginate(15)->withQueryString();

        return view('rt.laporan.index', [
            'laporan' => $laporan,
            'activeTab' => $activeTab,
            'kategoriList' => KategoriLaporan::query()->orderBy('nama')->get(),
        ]);
    }

    public function show(Laporan $laporan): View
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('view', $laporan);

        $laporan->load(['kategori', 'rt', 'user.warga', 'progress.user', 'pendukung.user']);

        $logs = Activity::query()
            ->where('subject_type', Laporan::class)
            ->where('subject_id', $laporan->id)
            ->with('causer')
            ->latest()
            ->get();

        return view('rt.laporan.show', [
            'laporan' => $laporan,
            'logs' => $logs,
        ]);
    }

    public function verifikasi(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        if ($laporan->status !== LaporanStatus::BARU) {
            return back()->with('error', 'Hanya laporan berstatus Baru Masuk yang dapat diverifikasi RT.');
        }

        $defaultFotoLaporan = $laporan->defaultVerifikasiFotoPaths();
        $gunakanFotoLaporan = $request->boolean('gunakan_foto_laporan', count($defaultFotoLaporan) > 0);
        $hasUploadedPhotos = $request->hasFile('foto_verifikasi');
        $canFallbackToLaporanPhotos = $gunakanFotoLaporan && count($defaultFotoLaporan) > 0;

        $validated = $request->validate([
            'catatan_rt' => ['nullable', 'string'],
            'jalur_penanganan' => ['required', 'in:mandiri,kades'],
            'gunakan_foto_laporan' => ['nullable', 'boolean'],
            'foto_verifikasi' => [
                ($hasUploadedPhotos || ! $canFallbackToLaporanPhotos) ? 'required' : 'nullable',
                'array',
                'min:1',
                'max:3',
            ],
            'foto_verifikasi.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'foto_verifikasi.required' => 'Unggah minimal 1 foto hasil cek lapangan.',
            'foto_verifikasi.max' => 'Maksimal 3 foto dokumentasi verifikasi.',
        ]);

        $storedPhotos = [];
        if ($hasUploadedPhotos) {
            foreach ($request->file('foto_verifikasi', []) as $file) {
                $storedPhotos[] = Storage::disk('public')->putFile('verifikasi', $file);
            }
        } elseif ($canFallbackToLaporanPhotos) {
            $storedPhotos = $defaultFotoLaporan;
        }

        $catatanRt = trim((string) ($validated['catatan_rt'] ?? ''));
        $catatanUntukDb = $catatanRt !== '' ? $catatanRt : null;
        $priorityInput = $this->prioritasService->validateInput($request, false);

        $updatePayload = [
            'status' => LaporanStatus::DIVERIFIKASI_RT,
            'catatan_rt' => $catatanUntukDb,
            'jalur_penanganan' => $validated['jalur_penanganan'],
            'foto_verifikasi' => $storedPhotos,
        ];
        if ($priorityInput['has_prioritas']) {
            $updatePayload['prioritas'] = $priorityInput['prioritas']->value;
        }
        if ($priorityInput['has_peringkat']) {
            $updatePayload['peringkat_prioritas'] = $priorityInput['peringkat_prioritas'];
        }

        $laporan->update($updatePayload);

        activity('rt_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties([
                'nomor_laporan' => $laporan->nomor_laporan,
                'jalur' => $validated['jalur_penanganan'],
            ])
            ->log("RT memverifikasi laporan {$laporan->nomor_laporan} (jalur: {$validated['jalur_penanganan']}).");

        $pesanVerifikasi = $catatanRt !== ''
            ? "Laporan {$laporan->nomor_laporan} telah diverifikasi Ketua RT dengan catatan: {$catatanRt}"
            : "Laporan {$laporan->nomor_laporan} telah disetujui dan diverifikasi oleh Ketua RT.";

        $this->notifyWarga(
            $laporan,
            'Laporan Anda Telah Diverifikasi RT',
            $pesanVerifikasi,
            'success'
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.laporan.show', $laporan)
            ->with('success', "Laporan {$laporan->nomor_laporan} berhasil diverifikasi.");
    }

    public function tolak(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        if ($laporan->status !== LaporanStatus::BARU) {
            return back()->with('error', 'Hanya laporan berstatus Baru Masuk yang dapat ditolak pada tahap verifikasi RT.');
        }

        $validated = $request->validate([
            'catatan_rt' => ['nullable', 'string'],
        ]);

        $catatanRt = trim((string) ($validated['catatan_rt'] ?? ''));
        $catatanUntukDb = $catatanRt !== '' ? $catatanRt : null;

        $laporan->update([
            'status' => LaporanStatus::DITOLAK_RT,
            'catatan_rt' => $catatanUntukDb,
        ]);

        activity('rt_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan])
            ->log("RT menolak laporan {$laporan->nomor_laporan}.");

        $pesanTolak = $catatanRt !== ''
            ? "Laporan {$laporan->nomor_laporan} ditolak Ketua RT: {$catatanRt}"
            : "Laporan {$laporan->nomor_laporan} tidak disetujui pada tahap verifikasi Ketua RT.";

        $this->notifyWarga(
            $laporan,
            'Laporan Ditolak Ketua RT',
            $pesanTolak,
            'danger'
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.laporan.show', $laporan)
            ->with('info', "Laporan {$laporan->nomor_laporan} ditolak.");
    }

    public function updateProgress(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        $allowed = ($laporan->status === LaporanStatus::DIVERIFIKASI_RT && $laporan->jalur_penanganan === 'mandiri')
            || $laporan->status === LaporanStatus::DALAM_PROSES
            || $laporan->status === LaporanStatus::DIINSTRUKSIKAN;

        if (! $allowed) {
            return back()->with('error', 'Progress hanya dapat ditambahkan untuk laporan yang ditangani RT.');
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:10', 'max:2000'],
            'foto' => ['nullable', 'array', 'max:3'],
            'foto.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'catatan.required' => 'Catatan perkembangan penanganan wajib diisi.',
            'catatan.min' => 'Catatan minimal 10 karakter.',
        ]);

        $storedPhotos = [];
        foreach ($request->file('foto', []) as $file) {
            $storedPhotos[] = Storage::disk('public')->putFile('verifikasi', $file);
        }

        LaporanProgress::create([
            'laporan_id' => $laporan->id,
            'user_id' => Auth::id(),
            'catatan' => $validated['catatan'],
            'foto' => $storedPhotos ?: null,
        ]);

        if ($laporan->status !== LaporanStatus::DALAM_PROSES) {
            $laporan->update(['status' => LaporanStatus::DALAM_PROSES]);
        }

        activity('rt_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan])
            ->log("RT memperbarui progress penanganan laporan {$laporan->nomor_laporan}.");

        $this->notifyWarga(
            $laporan,
            'Pembaruan Progres Penanganan RT',
            "Progres laporan {$laporan->nomor_laporan}: {$validated['catatan']}",
            'info'
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.laporan.show', $laporan)
            ->with('success', 'Progres penanganan berhasil dicatat.');
    }

    public function tandaiSelesai(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        $allowed = ($laporan->status === LaporanStatus::DIVERIFIKASI_RT && $laporan->jalur_penanganan === 'mandiri')
            || $laporan->status === LaporanStatus::DALAM_PROSES
            || $laporan->status === LaporanStatus::DIINSTRUKSIKAN;

        if (! $allowed) {
            return back()->with('error', 'Laporan ini tidak berada dalam tahap penanganan aktif.');
        }

        $validated = $request->validate([
            'konfirmasi' => ['accepted'],
            'foto_sebelum' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'foto_sesudah' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'catatan_penyelesaian' => ['nullable', 'string', 'max:1500'],
        ], [
            'konfirmasi.accepted' => 'Centang konfirmasi penyelesaian terlebih dahulu.',
            'foto_sebelum.required' => 'Foto kondisi sebelum penanganan wajib diunggah.',
            'foto_sesudah.required' => 'Foto kondisi sesudah selesai wajib diunggah.',
        ]);

        $beforePath = Storage::disk('public')->putFile('verifikasi', $request->file('foto_sebelum'));
        $afterPath = Storage::disk('public')->putFile('verifikasi', $request->file('foto_sesudah'));

        $laporan->update([
            'status' => LaporanStatus::SELESAI_RT,
            'foto_sebelum' => $beforePath,
            'foto_sesudah' => $afterPath,
            'catatan_penyelesaian' => $validated['catatan_penyelesaian'] ?? 'Penanganan di tingkat RT telah selesai.',
        ]);

        LaporanProgress::create([
            'laporan_id' => $laporan->id,
            'user_id' => Auth::id(),
            'catatan' => $validated['catatan_penyelesaian'] ?: 'Pekerjaan ditandai selesai oleh Ketua RT.',
            'foto' => [$beforePath, $afterPath],
        ]);

        activity('rt_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan])
            ->log("RT menandai laporan {$laporan->nomor_laporan} telah selesai.");

        $this->notifyWarga(
            $laporan,
            'Penanganan RT Selesai',
            "Penanganan laporan {$laporan->nomor_laporan} telah selesai dikerjakan Ketua RT.",
            'success'
        );

        $this->notifyKepalaDesa(
            'Laporan Selesai Oleh RT',
            "Ketua RT telah menandai laporan {$laporan->nomor_laporan} selesai untuk validasi akhir.",
            'info',
            route('kades.laporan.show', $laporan)
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.laporan.show', $laporan)
            ->with('success', "Laporan {$laporan->nomor_laporan} berhasil ditandai selesai.");
    }

    public function updatePrioritas(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        if (! $laporan->isEditableByRtForPrioritas()) {
            return back()->with('error', 'Peringkat prioritas RT hanya dapat diatur selama laporan ditangani di tingkat RT.');
        }

        $parsed = $this->prioritasService->validateInput($request, true);
        $this->prioritasService->updateByOfficer(
            $laporan,
            $parsed['prioritas'],
            $parsed['peringkat_prioritas'],
            Auth::user(),
            'rt_laporan',
            'Ketua RT'
        );

        return redirect()
            ->route('rt.laporan.show', $laporan)
            ->with('success', "Peringkat prioritas {$laporan->nomor_laporan} berhasil diperbarui.");
    }

    public function ajukanKeKades(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($laporan->rt_id);
        $this->authorize('verify', $laporan);

        if ($laporan->status !== LaporanStatus::DIVERIFIKASI_RT || $laporan->jalur_penanganan !== 'kades') {
            return back()->with('error', 'Hanya laporan terverifikasi jalur Kepala Desa yang dapat diajukan ke Kades.');
        }

        $validated = $request->validate([
            'rekomendasi_kades' => ['required', 'string', 'min:20', 'max:2000'],
            'urgensi' => ['required', 'in:rendah,sedang,tinggi'],
            'catatan_tambahan' => ['nullable', 'string', 'max:1000'],
            'bukti_foto' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'rekomendasi_kades.required' => 'Rekomendasi penanganan untuk Kepala Desa wajib diisi.',
            'rekomendasi_kades.min' => 'Rekomendasi minimal 20 karakter.',
            'urgensi.required' => 'Pilih tingkat urgensi laporan.',
        ]);

        $photos = is_array($laporan->foto_verifikasi) ? $laporan->foto_verifikasi : [];
        if ($request->hasFile('bukti_foto')) {
            $photos[] = Storage::disk('public')->putFile('verifikasi', $request->file('bukti_foto'));
        }

        if ($photos === []) {
            return back()
                ->withErrors(['bukti_foto' => 'Unggah bukti foto lapangan terlebih dahulu sebelum mengajukan ke Kepala Desa.'])
                ->withInput();
        }

        $rekomendasiLengkap = $validated['rekomendasi_kades'];
        if (filled($validated['catatan_tambahan'] ?? null)) {
            $rekomendasiLengkap .= "\n\nCatatan Tambahan RT: ".$validated['catatan_tambahan'];
        }

        $laporan->update([
            'status' => LaporanStatus::DIAJUKAN_KE_KADES,
            'rekomendasi_kades' => $rekomendasiLengkap,
            'urgensi' => $validated['urgensi'],
            'foto_verifikasi' => array_slice($photos, 0, 5),
        ]);

        activity('rt_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties([
                'nomor_laporan' => $laporan->nomor_laporan,
                'urgensi' => $validated['urgensi'],
            ])
            ->log("RT mengajukan laporan {$laporan->nomor_laporan} ke Kepala Desa (urgensi: {$validated['urgensi']}).");

        $this->notifyKepalaDesa(
            'Pengajuan Laporan Baru dari RT',
            "RT mengajukan laporan {$laporan->nomor_laporan} ({$laporan->judul}) untuk keputusan Kepala Desa.",
            'warning',
            route('kades.laporan.show', $laporan)
        );

        $this->notifyWarga(
            $laporan,
            'Laporan Diteruskan ke Kepala Desa',
            "Laporan {$laporan->nomor_laporan} sedang ditinjau Kepala Desa sesuai rekomendasi Ketua RT.",
            'info'
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.laporan.show', $laporan)
            ->with('success', "Laporan {$laporan->nomor_laporan} berhasil diajukan ke Kepala Desa.");
    }

    private function notifyWarga(Laporan $laporan, string $judul, string $pesan, string $tipe): void
    {
        $reporterIds = $laporan->allReporterUserIds();
        if ($reporterIds === []) {
            return;
        }

        foreach ($reporterIds as $reporterId) {
            Notifikasi::create([
                'user_id' => $reporterId,
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => $tipe,
                'url' => route('masyarakat.laporan-saya.show', $laporan),
            ]);
        }
    }
}
