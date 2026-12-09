<?php

namespace App\Http\Controllers\Rt;

use App\Enums\AlurPersetujuanSurat;
use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\Laporan;
use App\Models\Surat;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardRtController extends Controller
{
    use InteractsWithRtScope;

    public function index(): View
    {
        $rtId = $this->currentRtId();
        $user = Auth::user()->load('wilayah');

        $stats = [
            'laporan_baru' => Laporan::query()->where('rt_id', $rtId)->where('status', LaporanStatus::BARU->value)->count(),
            'laporan_diverifikasi' => Laporan::query()->where('rt_id', $rtId)->where('status', LaporanStatus::DIVERIFIKASI_RT->value)->count(),
            'laporan_dalam_proses' => Laporan::query()->where('rt_id', $rtId)->where('status', LaporanStatus::DALAM_PROSES->value)->count(),
            'laporan_selesai' => Laporan::query()
                ->where('rt_id', $rtId)
                ->whereIn('status', [LaporanStatus::SELESAI_RT->value, LaporanStatus::DIVALIDASI_KADES->value])
                ->count(),
            'surat_menunggu' => Surat::query()
                ->where('rt_id', $rtId)
                ->where('status', SuratStatus::DIAJUKAN->value)
                ->whereHas('jenis', fn ($jq) => $jq->where('alur_persetujuan', AlurPersetujuanSurat::RT->value))
                ->count(),
        ];

        $laporanTerbaru = Laporan::query()
            ->with(['kategori', 'user'])
            ->where('rt_id', $rtId)
            ->where('status', LaporanStatus::BARU->value)
            ->latest()
            ->take(5)
            ->get();

        $suratMenunggu = Surat::query()
            ->with(['jenis', 'user'])
            ->where('rt_id', $rtId)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->whereHas('jenis', fn ($jq) => $jq->where('alur_persetujuan', AlurPersetujuanSurat::RT->value))
            ->latest()
            ->take(5)
            ->get();

        $rawChart = Laporan::query()
            ->where('rt_id', $rtId)
            ->whereDate('created_at', '>=', Carbon::today()->subDays(6)->toDateString())
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total')
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $chartLabels = [];
        $chartValues = [];
        for ($i = 0; $i < 7; $i++) {
            $d = Carbon::today()->subDays(6 - $i);
            $k = $d->format('Y-m-d');
            $chartLabels[] = $d->translatedFormat('d M');
            $chartValues[] = (int) ($rawChart[$k] ?? 0);
        }

        $mapPins = Laporan::query()
            ->with('kategori')
            ->where('rt_id', $rtId)
            ->where('status', LaporanStatus::BARU->value)
            ->latest()
            ->take(50)
            ->get()
            ->map(static fn (Laporan $item): array => [
                'id' => $item->id,
                'nomor' => $item->nomor_laporan,
                'judul' => $item->judul,
                'kategori' => $item->kategori?->nama ?? '-',
                'status_label' => $item->status->label(),
                'warna' => $item->status->mapColor(),
                'poin_laporan' => (int) ($item->poin_laporan ?? 1),
                'ai_urgensi' => $item->ai_urgensi,
                'foto_url' => $item->resolvedFotoUrl(),
                'lat' => $item->latitude,
                'lng' => $item->longitude,
                'url' => route('rt.laporan.show', $item),
            ])
            ->values()
            ->all();

        $hour = (int) now()->format('G');
        $sapaan = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('rt.dashboard', [
            'rtUser' => $user,
            'rtName' => $user->wilayah?->nama ?? 'Wilayah RT',
            'stats' => $stats,
            'laporanTerbaru' => $laporanTerbaru,
            'suratMenunggu' => $suratMenunggu,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'mapPins' => $mapPins,
            'sapaan' => $sapaan,
        ]);
    }
}
