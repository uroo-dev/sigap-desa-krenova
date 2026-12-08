<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\StoreLaporanRequest;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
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

        $result = $this->triageService->processSubmission($user, $validated, $fotoPaths);
        $laporan = $result['laporan'];
        $nomorLaporan = $laporan->nomor_laporan;
        $triage = $result['triage'];

        if ($result['merged']) {
            $distance = (int) ($result['distance_meters'] ?? 0);
            $this->kirimNotifikasiGabungan($laporan, $user->name, $distance);

            return redirect()
                ->route('masyarakat.dashboard')
                ->with('success', "Laporan serupa ditemukan pada radius {$distance} m. Aduan Anda digabungkan ke {$nomorLaporan} (kini {$laporan->poin_laporan} poin laporan) agar ditangani bersamaan.");
        }

        $this->kirimNotifikasiLaporan($laporan, $nomorLaporan, $triage);

        $urgensiLabel = ucfirst($triage['urgensi']);

        return redirect()
            ->route('masyarakat.dashboard')
            ->with('success', "Laporan berhasil dikirim! Nomor tiket: {$nomorLaporan} · Analisa AI: Urgensi {$urgensiLabel}.");
    }

    /**
     * Kirim notifikasi pengajuan laporan baru ke Admin dan Ketua RT yang dituju.
     *
     * @param  array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}  $triage
     */
    private function kirimNotifikasiLaporan(Laporan $laporan, string $nomorLaporan, array $triage = []): void
    {
        $urgensiTag = filled($triage['urgensi'] ?? null) ? ' [Urgensi '.ucfirst((string) $triage['urgensi']).']' : '';
        $judul = 'Laporan Baru'.$urgensiTag.': '.$laporan->judul;

        $adminRecipients = User::role(RoleName::ADMIN->value)->get();
        foreach ($adminRecipients as $adminUser) {
            Notifikasi::create([
                'user_id' => $adminUser->id,
                'judul' => $judul,
                'pesan' => "Laporan {$nomorLaporan} dari warga ".($laporan->user?->name ?? 'warga').": {$laporan->judul}",
                'tipe' => 'laporan',
                'url' => route('admin.laporan.index'),
            ]);
        }

        $ketuaRtRecipients = User::role(RoleName::KETUA_RT->value)
            ->where('rt_id', $laporan->rt_id)
            ->get();
        foreach ($ketuaRtRecipients as $ketuaRtUser) {
            Notifikasi::create([
                'user_id' => $ketuaRtUser->id,
                'judul' => $judul,
                'pesan' => "Laporan {$nomorLaporan} dari warga ".($laporan->user?->name ?? 'warga').": {$laporan->judul}",
                'tipe' => 'laporan',
                'url' => route('rt.laporan.show', $laporan),
            ]);
        }
    }

    /**
     * Beritahu Admin dan Ketua RT bahwa ada pengaduan tambahan yang menambah poin laporan aktif.
     */
    private function kirimNotifikasiGabungan(Laporan $laporan, string $namaPelapor, int $distanceMeters): void
    {
        $judul = "Tambahan Poin Laporan ({$laporan->poin_laporan}x): {$laporan->judul}";
        $pesan = "{$namaPelapor} melaporkan masalah serupa pada radius {$distanceMeters} m dari {$laporan->nomor_laporan}. Total poin kini {$laporan->poin_laporan} pelapor.";

        foreach (User::role(RoleName::ADMIN->value)->get() as $adminUser) {
            Notifikasi::create([
                'user_id' => $adminUser->id,
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => 'laporan',
                'url' => route('admin.laporan.index'),
            ]);
        }

        foreach (User::role(RoleName::KETUA_RT->value)->where('rt_id', $laporan->rt_id)->get() as $rtUser) {
            Notifikasi::create([
                'user_id' => $rtUser->id,
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => 'warning',
                'url' => route('rt.laporan.show', $laporan),
            ]);
        }
    }
}
