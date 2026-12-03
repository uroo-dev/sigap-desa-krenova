<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\FasilitasDesa;
use App\Models\PotensiDesa;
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

        $potensi = PotensiDesa::query()
            ->aktif()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        return view('publik.peta', [
            'desa' => $desa,
            'dusun' => $dusun,
            'rw' => $rw,
            'rt' => $rt,
            'fasilitas' => $fasilitas,
            'potensi' => $potensi,
        ]);
    }
}
