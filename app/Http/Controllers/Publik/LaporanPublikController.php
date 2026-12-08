<?php

namespace App\Http\Controllers\Publik;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanPublikController extends Controller
{
    public function index(Request $request): View
    {
        $hiddenStatuses = [
            LaporanStatus::BARU->value,
            LaporanStatus::DITOLAK_RT->value,
        ];

        $search = trim($request->string('q')->toString());
        $statusFilter = trim($request->string('status')->toString());
        $kategoriFilter = $request->integer('kategori') ?: null;
        $rtFilter = $request->integer('rt') ?: null;

        $baseVisible = Laporan::query()->whereNotIn('status', $hiddenStatuses);

        $statsRow = (clone $baseVisible)
            ->selectRaw(
                'COUNT(*) as total, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as selesai, SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as diproses, COALESCE(SUM(poin_laporan), 0) as total_poin',
                [
                    LaporanStatus::SELESAI_RT->value,
                    LaporanStatus::DIVALIDASI_KADES->value,
                    LaporanStatus::DIVERIFIKASI_RT->value,
                    LaporanStatus::DIAJUKAN_KE_KADES->value,
                    LaporanStatus::DIINSTRUKSIKAN->value,
                    LaporanStatus::DALAM_PROSES->value,
                ]
            )
            ->first();

        $query = Laporan::with(['kategori:id,nama,slug,ikon', 'rt:id,nama'])
            ->whereNotIn('status', $hiddenStatuses)
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('nomor_laporan', 'like', "%{$search}%")
                        ->orWhere('judul', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhere('alamat_lokasi', 'like', "%{$search}%");
                });
            })
            ->when($kategoriFilter !== null, static fn ($q) => $q->where('kategori_id', $kategoriFilter))
            ->when($rtFilter !== null, static fn ($q) => $q->where('rt_id', $rtFilter))
            ->when($statusFilter !== '', static function ($q) use ($statusFilter): void {
                if ($statusFilter === 'diproses') {
                    $q->whereIn('status', [
                        LaporanStatus::DIVERIFIKASI_RT->value,
                        LaporanStatus::DIAJUKAN_KE_KADES->value,
                        LaporanStatus::DIINSTRUKSIKAN->value,
                        LaporanStatus::DALAM_PROSES->value,
                    ]);
                } elseif ($statusFilter === 'selesai') {
                    $q->whereIn('status', [
                        LaporanStatus::SELESAI_RT->value,
                        LaporanStatus::DIVALIDASI_KADES->value,
                    ]);
                } elseif ($statusFilter === 'tinjau') {
                    $q->whereIn('status', [
                        LaporanStatus::DITINJAU_ULANG->value,
                        LaporanStatus::DITOLAK_KADES->value,
                    ]);
                } elseif (LaporanStatus::tryFrom($statusFilter) !== null) {
                    $q->where('status', $statusFilter);
                }
            });

        $laporan = $query->latest()->paginate(12)->withQueryString();

        return view('publik.laporan', [
            'laporan' => $laporan,
            'stats' => [
                'total' => (int) ($statsRow->total ?? 0),
                'diproses' => (int) ($statsRow->diproses ?? 0),
                'selesai' => (int) ($statsRow->selesai ?? 0),
                'total_poin' => (int) ($statsRow->total_poin ?? 0),
            ],
            'categories' => KategoriLaporan::query()->where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'slug', 'ikon']),
            'rts' => Wilayah::rt()->orderBy('nama')->get(['id', 'nama']),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'kategoriFilter' => $kategoriFilter,
            'rtFilter' => $rtFilter,
        ]);
    }

    public function show(Laporan $laporan): View
    {
        // Jangan tampilkan laporan yang belum diverifikasi atau ditolak oleh RT
        abort_if(
            in_array($laporan->status, [LaporanStatus::BARU, LaporanStatus::DITOLAK_RT], true),
            404
        );

        // Hanya muat relasi publik; jangan pernah memuat relasi user demi menjaga anonimitas pelapor
        $laporan->load(['kategori', 'rt', 'progress']);

        return view('publik.laporan-detail', compact('laporan'));
    }
}
