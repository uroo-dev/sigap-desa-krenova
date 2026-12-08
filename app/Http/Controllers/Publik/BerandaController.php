<?php

namespace App\Http\Controllers\Publik;

use App\Enums\JabatanAparatur;
use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\AparaturDesa;
use App\Models\Berita;
use App\Models\FasilitasDesa;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\PengumumanDesa;
use App\Models\PotensiDesa;
use App\Models\Surat;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $desa = Wilayah::where('tipe', 'desa')->first();

        $pengumuman = PengumumanDesa::aktif()
            ->semua()
            ->with('publishedBy:id,name')
            ->latest('published_at')
            ->take(5)
            ->get();

        $dusunItems = Wilayah::where('tipe', 'dusun')->orderBy('nama')->get(['id', 'nama', 'kode', 'luas_ha']);
        $rwItems = Wilayah::where('tipe', 'rw')->orderBy('nama')->get(['id', 'nama', 'kode', 'parent_id', 'dusun_id']);
        $gisRt = Wilayah::rt()
            ->select(['id', 'nama', 'kode', 'parent_id', 'dusun_id', 'luas_ha', 'geojson'])
            ->with(['parent:id,nama', 'dusun:id,nama'])
            ->withCount('warga')
            ->orderBy('nama')
            ->get();

        $ringkasanDusun = $dusunItems->map(static function (Wilayah $dusun) use ($rwItems, $gisRt): array {
            $matchingRwIds = $rwItems
                ->filter(static fn (Wilayah $rw): bool => (int) ($rw->dusun_id ?? $rw->parent_id) === (int) $dusun->id)
                ->pluck('id')
                ->all();

            $matchingRts = $gisRt->filter(static fn (Wilayah $rt): bool => (int) $rt->dusun_id === (int) $dusun->id
                || in_array((int) $rt->parent_id, $matchingRwIds, true));

            return [
                'id' => $dusun->id,
                'nama' => $dusun->nama,
                'kode' => $dusun->kode,
                'luas_ha' => $dusun->luas_ha,
                'rw_count' => count($matchingRwIds),
                'rt_count' => $matchingRts->count(),
                'warga_count' => (int) $matchingRts->sum('warga_count'),
            ];
        })->values();

        $aparaturDesa = AparaturDesa::aktif()
            ->with('wilayah:id,nama,tipe')
            ->get(['id', 'nama_lengkap', 'jabatan', 'wilayah_id', 'foto', 'masa_jabatan_mulai', 'masa_jabatan_selesai'])
            ->sortBy(static fn (AparaturDesa $item): array => [
                $item->jabatan instanceof JabatanAparatur ? $item->jabatan->urutan() : 99,
                $item->nama_lengkap,
            ])
            ->map(static function (AparaturDesa $item): array {
                $jabatanEnum = $item->jabatan instanceof JabatanAparatur
                    ? $item->jabatan
                    : JabatanAparatur::tryFrom((string) $item->jabatan);

                $fotoUrl = (filled($item->foto) && Storage::disk('public')->exists($item->foto))
                    ? Storage::disk('public')->url($item->foto)
                    : null;

                $mulai = $item->masa_jabatan_mulai?->format('Y');
                $selesai = $item->masa_jabatan_selesai?->format('Y');
                $periode = match (true) {
                    $mulai && $selesai => $mulai.' – '.$selesai,
                    (bool) $mulai => 'Sejak '.$mulai,
                    default => null,
                };

                return [
                    'id' => $item->id,
                    'nama' => $item->nama_lengkap,
                    'jabatan' => $item->jabatan_label,
                    'jabatan_kode' => $jabatanEnum?->value ?? (string) $item->jabatan,
                    'kelompok' => $jabatanEnum?->requiresWilayah() ? 'wilayah' : 'perangkat',
                    'wilayah' => $item->wilayah?->nama,
                    'foto_url' => $fotoUrl,
                    'periode' => $periode,
                ];
            })
            ->values();

        $laporanStats = Laporan::query()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as selesai', [LaporanStatus::DIVALIDASI_KADES->value])
            ->first();

        return view('publik.beranda', [
            'desa' => $desa,
            'beritaTerbaru' => Berita::published()
                ->latest('published_at')
                ->take(6)
                ->get(['id', 'judul', 'slug', 'ringkasan', 'isi', 'foto', 'tipe', 'published_at']),
            'pengumumanDesa' => $pengumuman,
            // Section "Laporan Publik" — laporan terverifikasi terbaru; identitas pelapor tidak dimuat.
            'laporanTerbaru' => Laporan::with(['kategori:id,nama', 'rt:id,nama'])
                ->whereNotIn('status', [
                    LaporanStatus::BARU->value,
                    LaporanStatus::DITOLAK_RT->value,
                ])
                ->latest()
                ->take(4)
                ->get(),
            'totalLaporan' => (int) ($laporanStats->total ?? 0),
            'laporanSelesai' => (int) ($laporanStats->selesai ?? 0),
            'totalWarga' => Warga::count(),
            'totalKk' => Keluarga::count(),
            'totalDusun' => $dusunItems->count(),
            'totalRw' => $rwItems->count(),
            'totalRt' => $gisRt->count(),
            'totalPotensi' => PotensiDesa::aktif()->count(),
            'totalSuratTerbit' => Surat::where('status', SuratStatus::DITERBITKAN->value)->count(),
            'luasWilayah' => $this->luasWilayah($desa),
            'gisRt' => $gisRt,
            'ringkasanDusun' => $ringkasanDusun,
            'aparaturDesa' => $aparaturDesa,
            'gisFasilitas' => FasilitasDesa::query()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get(['id', 'nama', 'kategori', 'latitude', 'longitude']),
            'totalFasilitas' => FasilitasDesa::count(),
        ]);
    }

    /**
     * Perkiraan luas wilayah dalam km², diambil dari pengaturan "luas_wilayah"
     * atau dihitung dari geometri batas desa/RT yang sudah didigitasi.
     */
    private function luasWilayah(?Wilayah $desa): ?float
    {
        $manual = str_replace(',', '.', (string) pengaturan('luas_wilayah'));

        if (is_numeric($manual)) {
            return (float) $manual;
        }

        $geometries = $desa?->geojson
            ? [$desa->geojson]
            : Wilayah::query()->rt()->whereNotNull('geojson')->pluck('geojson')->all();

        $totalSquareMeters = 0.0;

        foreach ($geometries as $geojson) {
            $geometry = Wilayah::extractValidPolygonGeometry(
                is_string($geojson) ? $geojson : json_encode($geojson)
            );

            if ($geometry === null) {
                continue;
            }

            $polygons = $geometry['type'] === 'Polygon'
                ? [$geometry['coordinates']]
                : $geometry['coordinates'];

            foreach ($polygons as $polygon) {
                $signedArea = 0.0;

                foreach ($polygon as $ring) {
                    $signedArea += $this->ringAreaInSquareMeters($ring);
                }

                $totalSquareMeters += abs($signedArea);
            }
        }

        return $totalSquareMeters > 0 ? $totalSquareMeters / 1_000_000 : null;
    }

    /**
     * Hitung luas satu ring polygon (meter persegi) memakai proyeksi lokal sederhana.
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $ring
     */
    private function ringAreaInSquareMeters(array $ring): float
    {
        $points = count($ring);

        if ($points < 4) {
            return 0.0;
        }

        $latitude = deg2rad((float) ($ring[0][1] ?? 0));
        $metersPerDegreeLatitude = 111132.92 - (559.82 * cos(2 * $latitude)) + (1.175 * cos(4 * $latitude));
        $metersPerDegreeLongitude = (111412.84 * cos($latitude)) - (93.5 * cos(3 * $latitude));

        $area = 0.0;

        for ($i = 0; $i < $points - 1; $i++) {
            $x1 = (float) $ring[$i][0] * $metersPerDegreeLongitude;
            $y1 = (float) $ring[$i][1] * $metersPerDegreeLatitude;
            $x2 = (float) $ring[$i + 1][0] * $metersPerDegreeLongitude;
            $y2 = (float) $ring[$i + 1][1] * $metersPerDegreeLatitude;

            $area += ($x1 * $y2) - ($x2 * $y1);
        }

        return $area / 2;
    }
}
