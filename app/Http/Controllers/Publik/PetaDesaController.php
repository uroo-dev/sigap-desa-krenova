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
        $desa = Wilayah::where('tipe', 'desa')->first();
        $dusun = Wilayah::where('tipe', 'dusun')->orderBy('nama')->get();
        $rw = Wilayah::where('tipe', 'rw')->with(['parent', 'dusun'])->orderBy('nama')->get();
        $rt = Wilayah::rt()->with(['parent', 'dusun', 'kepalaUser'])->withCount('warga')->orderBy('nama')->get();

        $fasilitas = FasilitasDesa::query()
            ->with('rt')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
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
