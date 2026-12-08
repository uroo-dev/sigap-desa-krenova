<?php

namespace App\Http\Controllers\Kades;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Pengaturan;
use App\Models\Surat;
use App\Models\Warga;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatistikKadesController extends Controller
{
    public function index(Request $request): View
    {
        $periode = in_array((int) $request->query('periode', 30), [7, 30, 90], true)
            ? (int) $request->query('periode', 30)
            : 30;

        $startDate = Carbon::today()->subDays($periode - 1);

        // Statistik Laporan
        $laporanTotal = Laporan::query()->count();
        $laporanRawStatus = Laporan::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $laporanByStatus = collect(LaporanStatus::cases())->map(static fn (LaporanStatus $st): array => [
            'label' => $st->label(),
            'status' => $st,
            'total' => (int) ($laporanRawStatus[$st->value] ?? 0),
        ])->all();

        $laporanByKategori = KategoriLaporan::query()
            ->withCount('laporan')
            ->orderByDesc('laporan_count')
            ->get();

        $laporanByRt = Wilayah::rt()
            ->withCount('laporan')
            ->orderBy('nama')
            ->get();

        // Statistik Kependudukan
        $wargaAktif = Warga::query()->aktif()->get(['jenis_kelamin', 'tanggal_lahir']);
        $totalPenduduk = $wargaAktif->count();
        $pendudukByRt = Wilayah::rt()
            ->withCount(['warga' => fn ($q) => $q->aktif()])
            ->orderBy('nama')
            ->get();

        $genderStats = [
            'Laki-laki' => $wargaAktif->where('jenis_kelamin', 'L')->count(),
            'Perempuan' => $wargaAktif->where('jenis_kelamin', 'P')->count(),
        ];

        $ageGroups = [
            '0-5' => 0,
            '6-12' => 0,
            '13-17' => 0,
            '18-30' => 0,
            '31-50' => 0,
            '51+' => 0,
        ];
        $today = Carbon::today();
        foreach ($wargaAktif as $item) {
            if (! $item->tanggal_lahir) {
                continue;
            }
            $age = (int) $item->tanggal_lahir->diffInYears($today);
            $bucket = match (true) {
                $age <= 5 => '0-5',
                $age <= 12 => '6-12',
                $age <= 17 => '13-17',
                $age <= 30 => '18-30',
                $age <= 50 => '31-50',
                default => '51+',
            };
            $ageGroups[$bucket]++;
        }

        // Statistik Surat
        $suratTotal = Surat::query()->count();
        $suratRawStatus = Surat::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $suratByStatus = collect(SuratStatus::cases())->map(static fn (SuratStatus $st): array => [
            'label' => $st->label(),
            'status' => $st,
            'total' => (int) ($suratRawStatus[$st->value] ?? 0),
        ])->all();

        $suratByJenis = JenisSurat::query()
            ->withCount('surat')
            ->orderByDesc('surat_count')
            ->get();

        // Tren periode (Laporan & Surat per tanggal)
        $rawTrenLaporan = Laporan::query()
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total')
            ->whereDate('created_at', '>=', $startDate->toDateString())
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $rawTrenSurat = Surat::query()
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total')
            ->whereDate('created_at', '>=', $startDate->toDateString())
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $trendLabels = [];
        $trendLaporan = [];
        $trendSurat = [];

        for ($i = 0; $i < $periode; $i++) {
            $d = Carbon::today()->subDays($periode - 1 - $i);
            $k = $d->format('Y-m-d');
            $trendLabels[] = $d->format('d M');
            $trendLaporan[] = (int) ($rawTrenLaporan[$k] ?? 0);
            $trendSurat[] = (int) ($rawTrenSurat[$k] ?? 0);
        }

        // Laporan Kinerja Pelayanan (SLA, Durasi Rata-rata, Ketepatan Target, Performa RT)
        $laporanSelesaiRows = Laporan::query()
            ->whereIn('status', [LaporanStatus::SELESAI_RT->value, LaporanStatus::DIVALIDASI_KADES->value])
            ->get(['status', 'created_at', 'updated_at', 'instruksi_target_selesai']);

        $laporanSelesaiCount = $laporanSelesaiRows->count();
        $laporanTervalidasiCount = $laporanSelesaiRows
            ->where('status', LaporanStatus::DIVALIDASI_KADES)
            ->count();
        $laporanCompletionRate = $laporanTotal > 0
            ? round(($laporanSelesaiCount / $laporanTotal) * 100, 1)
            : 0.0;

        $durasiLaporanJam = $laporanSelesaiRows
            ->filter(fn ($row) => $row->created_at && $row->updated_at)
            ->map(fn ($row) => max(0, $row->created_at->diffInMinutes($row->updated_at) / 60))
            ->values();
        $avgDurasiLaporanJam = $durasiLaporanJam->isNotEmpty()
            ? round((float) $durasiLaporanJam->avg(), 1)
            : 0.0;

        $laporanDenganTarget = $laporanSelesaiRows->filter(fn ($row) => filled($row->instruksi_target_selesai));
        $laporanTepatTarget = $laporanDenganTarget
            ->filter(fn ($row) => $row->updated_at && $row->updated_at->toDateString() <= $row->instruksi_target_selesai->toDateString())
            ->count();
        $laporanTerlambat = max(0, $laporanDenganTarget->count() - $laporanTepatTarget);

        $suratTerbitRows = Surat::query()
            ->where('status', SuratStatus::DITERBITKAN->value)
            ->get(['created_at', 'tanggal_pengajuan', 'tanggal_terbit']);

        $suratDiterbitkanCount = $suratTerbitRows->count();
        $suratCompletionRate = $suratTotal > 0
            ? round(($suratDiterbitkanCount / $suratTotal) * 100, 1)
            : 0.0;

        $durasiSuratJam = $suratTerbitRows
            ->filter(fn ($row) => ($row->tanggal_pengajuan || $row->created_at) && $row->tanggal_terbit)
            ->map(function ($row): float {
                $mulai = $row->tanggal_pengajuan ?? $row->created_at;

                return max(0, $mulai->diffInMinutes($row->tanggal_terbit) / 60);
            })
            ->values();
        $avgDurasiSuratJam = $durasiSuratJam->isNotEmpty()
            ? round((float) $durasiSuratJam->avg(), 1)
            : 0.0;

        $rtPerformance = Wilayah::rt()
            ->withCount([
                'warga as penduduk_aktif_count' => fn ($q) => $q->aktif(),
                'laporan as laporan_total_count',
                'laporan as laporan_selesai_count' => fn ($q) => $q->whereIn('status', [
                    LaporanStatus::SELESAI_RT->value,
                    LaporanStatus::DIVALIDASI_KADES->value,
                ]),
                'laporan as laporan_proses_count' => fn ($q) => $q->whereIn('status', [
                    LaporanStatus::DIAJUKAN_KE_KADES->value,
                    LaporanStatus::DIINSTRUKSIKAN->value,
                    LaporanStatus::DALAM_PROSES->value,
                ]),
                'surat as surat_total_count',
                'surat as surat_terbit_count' => fn ($q) => $q->where('status', SuratStatus::DITERBITKAN->value),
            ])
            ->orderBy('nama')
            ->get()
            ->map(static function (Wilayah $rt): array {
                $laporanTotalRt = (int) $rt->laporan_total_count;
                $laporanSelesaiRt = (int) $rt->laporan_selesai_count;
                $suratTotalRt = (int) $rt->surat_total_count;
                $suratTerbitRt = (int) $rt->surat_terbit_count;

                return [
                    'nama' => $rt->nama,
                    'penduduk_aktif' => (int) $rt->penduduk_aktif_count,
                    'laporan_total' => $laporanTotalRt,
                    'laporan_selesai' => $laporanSelesaiRt,
                    'laporan_proses' => (int) $rt->laporan_proses_count,
                    'rasio_laporan' => $laporanTotalRt > 0 ? round(($laporanSelesaiRt / $laporanTotalRt) * 100, 1) : 0.0,
                    'surat_total' => $suratTotalRt,
                    'surat_terbit' => $suratTerbitRt,
                    'rasio_surat' => $suratTotalRt > 0 ? round(($suratTerbitRt / $suratTotalRt) * 100, 1) : 0.0,
                ];
            })
            ->values();

        $identitasDesa = Pengaturan::query()
            ->whereIn('key', ['nama_desa', 'kecamatan', 'kabupaten'])
            ->pluck('value', 'key');

        return view('kades.statistik.index', [
            'periode' => $periode,
            'laporanTotal' => $laporanTotal,
            'laporanByStatus' => $laporanByStatus,
            'laporanByKategori' => $laporanByKategori,
            'laporanByRt' => $laporanByRt,
            'totalPenduduk' => $totalPenduduk,
            'pendudukByRt' => $pendudukByRt,
            'genderStats' => $genderStats,
            'ageGroups' => $ageGroups,
            'suratTotal' => $suratTotal,
            'suratByStatus' => $suratByStatus,
            'suratByJenis' => $suratByJenis,
            'trendLabels' => $trendLabels,
            'trendLaporan' => $trendLaporan,
            'trendSurat' => $trendSurat,
            'kinerja' => [
                'laporan_selesai' => $laporanSelesaiCount,
                'laporan_tervalidasi' => $laporanTervalidasiCount,
                'laporan_rate' => $laporanCompletionRate,
                'avg_laporan_jam' => $avgDurasiLaporanJam,
                'tepat_target' => $laporanTepatTarget,
                'terlambat' => $laporanTerlambat,
                'surat_terbit' => $suratDiterbitkanCount,
                'surat_rate' => $suratCompletionRate,
                'avg_surat_jam' => $avgDurasiSuratJam,
                'peninjauan_count' => (int) ($laporanRawStatus[LaporanStatus::DITINJAU_ULANG->value] ?? 0),
            ],
            'rtPerformance' => $rtPerformance,
            'identitasDesa' => $identitasDesa,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $periode = in_array((int) $request->query('periode', 30), [7, 30, 90], true)
            ? (int) $request->query('periode', 30)
            : 30;

        $rtRows = Wilayah::rt()
            ->withCount([
                'laporan',
                'laporan as laporan_selesai_count' => fn ($q) => $q->whereIn('status', [
                    LaporanStatus::SELESAI_RT->value,
                    LaporanStatus::DIVALIDASI_KADES->value,
                ]),
                'surat',
                'surat as surat_terbit_count' => fn ($q) => $q->where('status', SuratStatus::DITERBITKAN->value),
                'warga' => fn ($q) => $q->aktif(),
            ])
            ->orderBy('nama')
            ->get();

        return response()->streamDownload(static function () use ($rtRows, $periode): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Wilayah RT',
                'Penduduk Aktif',
                'Total Laporan',
                'Laporan Selesai',
                'Rasio Selesai (%)',
                'Total Surat',
                'Surat Diterbitkan',
                'Periode Analitik (Hari)',
            ]);

            foreach ($rtRows as $rt) {
                $nama = preg_match('/^[=+\-@]/', (string) $rt->nama) ? "'".$rt->nama : $rt->nama;
                $rasio = $rt->laporan_count > 0 ? round(($rt->laporan_selesai_count / $rt->laporan_count) * 100, 1) : 0;
                fputcsv($handle, [
                    $nama,
                    $rt->warga_count,
                    $rt->laporan_count,
                    $rt->laporan_selesai_count,
                    $rasio,
                    $rt->surat_count,
                    $rt->surat_terbit_count,
                    $periode,
                ]);
            }

            fclose($handle);
        }, "statistik-kinerja-desa-{$periode}h.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
