<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Berita;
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

        return view('publik.informasi-detail', compact('berita'));
    }
}
