<?php

namespace App\Http\Controllers\Publik;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Models\FasilitasDesa;
use App\Models\Laporan;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Illuminate\View\View;

class PetaDesaController extends Controller
{
    public function index(): View
    {
        $desa = Wilayah::where('tipe', 'desa')->first(['id', 'nama', 'kode', 'geojson']);
        $dusun = Wilayah::where('tipe', 'dusun')->orderBy('nama')->get(['id', 'nama', 'kode', 'geojson']);
        $rw = Wilayah::where('tipe', 'rw')->with(['parent:id,nama', 'dusun:id,nama'])->orderBy('nama')->get(['id', 'nama', 'kode', 'parent_id', 'dusun_id', 'geojson']);
        $rt = Wilayah::rt()->with(['parent:id,nama', 'dusun:id,nama'])->withCount('warga')->orderBy('nama')->get(['id', 'nama', 'kode', 'parent_id', 'dusun_id', 'luas_ha', 'geojson']);

        $fasilitas = FasilitasDesa::query()
            ->with('rt:id,nama')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'nama', 'kategori', 'kondisi', 'alamat', 'rt_id', 'latitude', 'longitude'])
            ->map(fn (FasilitasDesa $f): array => [
                'id' => $f->id,
                'nama' => $f->nama,
                'kategori' => $f->kategori,
                'kategori_label' => SiakStandards::fasilitasKategoriLabel($f->kategori),
                'kondisi' => SiakStandards::FASILITAS_KONDISI[$f->kondisi ?? 'baik'] ?? 'Baik',
                'alamat' => $f->alamat,
                'rt' => $f->rt?->nama,
                'latitude' => $f->latitude,
                'longitude' => $f->longitude,
            ]);

        $laporan = Laporan::query()
            ->with(['kategori', 'rt'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotIn('status', [
                LaporanStatus::BARU->value,
                LaporanStatus::DITOLAK_RT->value,
            ])
            ->latest()
            ->take(200)
            ->get()
            ->map(static function (Laporan $item): array {
                $statusEnum = $item->status ?? LaporanStatus::DIVERIFIKASI_RT;

                return [
                    'id' => $item->id,
                    'nomor' => $item->nomor_laporan,
                    'judul' => $item->judul,
                    'kategori' => $item->kategori?->nama ?? '-',
                    'rt' => $item->rt?->nama ?? '-',
                    'lokasi' => $item->alamat_lokasi ?: ($item->rt?->nama ?? '-'),
                    'status_label' => $statusEnum->label(),
                    'warna' => $statusEnum->mapColor(),
                    'poin_laporan' => (int) ($item->poin_laporan ?? 1),
                    'ai_urgensi' => $item->ai_urgensi,
                    'foto_url' => $item->resolvedFotoUrl(),
                    'latitude' => (float) $item->latitude,
                    'longitude' => (float) $item->longitude,
                    'url' => route('publik.laporan.detail', $item),
                ];
            })
            ->values();

        return view('publik.peta', [
            'desa' => $desa,
            'dusun' => $dusun,
            'rw' => $rw,
            'rt' => $rt,
            'fasilitas' => $fasilitas,
            'laporan' => $laporan,
        ]);
    }
}
