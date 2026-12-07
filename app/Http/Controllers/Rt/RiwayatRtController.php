<?php

namespace App\Http\Controllers\Rt;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\Laporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiwayatRtController extends Controller
{
    use InteractsWithRtScope;

    public function index(Request $request): View
    {
        $rtId = $this->currentRtId();
        $activeTab = $request->query('tab') === 'aktivitas' ? 'aktivitas' : 'laporan';
        $statusFilter = (string) $request->query('status', '');

        $laporan = null;
        $activities = null;

        if ($activeTab === 'aktivitas') {
            $user = Auth::user();
            $activities = Activity::query()
                ->where('causer_id', $user?->id)
                ->where('causer_type', $user?->getMorphClass())
                ->latest()
                ->paginate(15)
                ->withQueryString();
        } else {
            $laporan = $this->buildFilteredQuery($request, $rtId)
                ->latest('updated_at')
                ->paginate(15)
                ->withQueryString();
        }

        return view('rt.riwayat.index', [
            'activeTab' => $activeTab,
            'laporan' => $laporan,
            'activities' => $activities,
            'statusFilter' => $statusFilter,
            'riwayatStatuses' => [
                LaporanStatus::SELESAI_RT,
                LaporanStatus::DIVALIDASI_KADES,
                LaporanStatus::DITOLAK_KADES,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rtId = $this->currentRtId();
        $rows = $this->buildFilteredQuery($request, $rtId)
            ->latest('updated_at')
            ->get();

        return response()->streamDownload(static function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Nomor Laporan', 'Judul', 'Kategori', 'Status', 'Jalur', 'Tanggal Pembaruan']);

            foreach ($rows as $row) {
                $judul = preg_match('/^[=+\-@]/', (string) $row->judul) ? "'".$row->judul : $row->judul;
                fputcsv($handle, [
                    $row->nomor_laporan,
                    $judul,
                    $row->kategori?->nama ?? '-',
                    $row->status->label(),
                    $row->jalur_penanganan ?? '-',
                    $row->updated_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($handle);
        }, 'riwayat-penanganan-rt.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildFilteredQuery(Request $request, int $rtId): Builder
    {
        $allowedStatuses = [
            LaporanStatus::SELESAI_RT->value,
            LaporanStatus::DIVALIDASI_KADES->value,
            LaporanStatus::DITOLAK_KADES->value,
        ];

        $statusFilter = (string) $request->query('status', '');

        return Laporan::query()
            ->with(['kategori', 'user'])
            ->where('rt_id', $rtId)
            ->when(
                in_array($statusFilter, $allowedStatuses, true),
                fn (Builder $q) => $q->where('status', $statusFilter),
                fn (Builder $q) => $q->whereIn('status', $allowedStatuses)
            )
            ->when($request->filled('tanggal_dari'), fn (Builder $q) => $q->whereDate('updated_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn (Builder $q) => $q->whereDate('updated_at', '<=', $request->string('tanggal_sampai')->toString()));
    }
}
