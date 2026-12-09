<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\PengumumanDesa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InformasiDesaController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = in_array($request->query('tipe'), ['berita', 'pengumuman', 'agenda'], true)
            ? (string) $request->query('tipe')
            : null;

        return view('publik.informasi', [
            'berita' => Berita::published()
                ->with('user:id,name')
                ->when($tipe !== null, fn ($q) => $q->where('tipe', $tipe), fn ($q) => $q->where('tipe', 'berita'))
                ->latest('published_at')
                ->paginate(10)
                ->withQueryString(),
            'pengumuman' => Berita::published()->where('tipe', 'pengumuman')->latest('published_at')->take(5)->get(),
            'agenda' => Berita::published()->where('tipe', 'agenda')->latest('published_at')->take(5)->get(),
        ]);
    }

    public function show(string $slug): View
    {
        $berita = Berita::published()->with('user:id,name')->where('slug', $slug)->firstOrFail();

        $beritaTerkait = Berita::published()
            ->where('id', '!=', $berita->id)
            ->orderByRaw('CASE WHEN tipe = ? THEN 0 ELSE 1 END', [$berita->tipe])
            ->latest('published_at')
            ->take(4)
            ->get();

        $pengumuman = Berita::published()
            ->where('id', '!=', $berita->id)
            ->where('tipe', 'pengumuman')
            ->latest('published_at')
            ->take(3)
            ->get();

        $agenda = Berita::published()
            ->where('id', '!=', $berita->id)
            ->where('tipe', 'agenda')
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('publik.informasi-detail', compact('berita', 'beritaTerkait', 'pengumuman', 'agenda'));
    }

    public function showPengumuman(PengumumanDesa $pengumuman): View
    {
        $isPublicActive = PengumumanDesa::aktif()
            ->semua()
            ->whereKey($pengumuman->id)
            ->exists();

        abort_unless($isPublicActive, 404);

        $pengumuman->load(['publishedBy:id,name', 'rt:id,nama']);

        $pengumumanLainnya = PengumumanDesa::aktif()
            ->semua()
            ->with('publishedBy:id,name')
            ->whereKeyNot($pengumuman->id)
            ->latest('published_at')
            ->take(4)
            ->get();

        $beritaTerkait = Berita::published()
            ->latest('published_at')
            ->take(4)
            ->get();

        return view('publik.pengumuman-detail', compact('pengumuman', 'pengumumanLainnya', 'beritaTerkait'));
    }
}
