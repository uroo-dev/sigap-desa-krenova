<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\StoreLaporanRequest;
use App\Models\KategoriLaporan;
use App\Models\Wilayah;
use App\Services\LaporanAiTriageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanAiTriageService $triageService,
    ) {}

    /**
     * FR-LAP-01 s.d. FR-LAP-05 — Formulir pembuatan laporan masalah warga.
     */
    public function create(): View
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        $rtList = Wilayah::rt()
            ->orderBy('nama')
            ->get();

        $defaultRtId = old('rt_id', $user->warga?->rt_id ?? $user->rt_id);

        return view('masyarakat.laporan.create', [
            'kategoriList' => KategoriLaporan::query()
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(),
            'rtList' => $rtList,
            'defaultRtId' => $defaultRtId,
            'rtGeoJson' => $rtList
                ->map(fn (Wilayah $rt): array => [
                    'id' => $rt->id,
                    'nama' => $rt->nama,
                    'geojson' => $rt->geojson,
                ])
                ->filter(fn (array $rt): bool => ! empty($rt['geojson']))
                ->values(),
        ]);
    }

    /**
     * Simpan laporan baru milik warga terautentikasi dengan status awal Menunggu.
     */
    public function store(StoreLaporanRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $fotoPaths = [];
        foreach ($request->file('foto') as $file) {
            $fotoPaths[] = $file->store('laporan', 'public');
        }

        $laporan = $this->triageService->createInitialSubmission($user, $validated, $fotoPaths);

        if (config('sigap.ai_triage_enabled', false)) {
            $this->triageService->dispatchBackgroundTriage($laporan->id);

            return redirect()
                ->route('masyarakat.dashboard')
                ->with('success', "Laporan berhasil dikirim! Nomor tiket: {$laporan->nomor_laporan}. Analisa foto, urgensi & duplikasi AI sedang berjalan otomatis.");
        }

        $this->triageService->notifyDirectSubmission($laporan);

        return redirect()
            ->route('masyarakat.dashboard')
            ->with('success', "Laporan berhasil dikirim! Nomor tiket: {$laporan->nomor_laporan}. Laporan langsung diteruskan ke Ketua RT & pihak berwenang.");
    }
}
