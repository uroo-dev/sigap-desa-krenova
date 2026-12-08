<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\PengumumanDesa;
use App\Models\Wilayah;
use App\Services\HtmlSanitizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengumumanDesaController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PengumumanDesa::class);

        $tipe = (string) $request->query('tipe', '');
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $pengumuman = PengumumanDesa::query()
            ->with(['publishedBy', 'rt'])
            ->when(in_array($tipe, ['semua', 'rt'], true), fn ($q) => $q->where('tipe', $tipe))
            ->when($status === 'aktif', fn ($q) => $q->aktif())
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhere('isi', 'like', "%{$search}%");
            }))
            ->latest('published_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $rtList = Wilayah::rt()->orderBy('nama')->get();

        return view('kades.pengumuman.index', [
            'pengumuman' => $pengumuman,
            'rtList' => $rtList,
            'tipe' => $tipe,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', PengumumanDesa::class);

        return view('kades.pengumuman.create', [
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PengumumanDesa::class);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'tipe' => ['required', 'string', 'in:rt,semua'],
            'rt_id' => ['nullable', 'required_if:tipe,rt', 'exists:wilayah,id'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'rt_id.required_if' => 'Pilih wilayah RT tujuan apabila pengumuman ditujukan untuk RT tertentu.',
        ]);

        if ($data['tipe'] === 'semua') {
            $data['rt_id'] = null;
        }

        $data['isi'] = $this->sanitizer->sanitize($data['isi']);
        $data['published_at'] = $data['published_at'] ?? now();
        $data['published_by'] = Auth::id();
        $data['is_active'] = $request->boolean('is_active', true);

        $pengumuman = PengumumanDesa::create($data);

        activity('kades_pengumuman')
            ->performedOn($pengumuman)
            ->causedBy(Auth::user())
            ->withProperties(['judul' => $pengumuman->judul, 'tipe' => $pengumuman->tipe])
            ->log("Kades mempublikasikan pengumuman: {$pengumuman->judul}.");

        return redirect()->route('kades.pengumuman.index')
            ->with('success', 'Pengumuman desa berhasil dipublikasikan.');
    }

    public function indexMasyarakat(): View
    {
        $rtId = Auth::user()?->rt_id;

        $pengumuman = PengumumanDesa::aktif()
            ->untukRT($rtId)
            ->with(['publishedBy', 'rt'])
            ->latest('published_at')
            ->paginate(10);

        return view('masyarakat.pengumuman.index', [
            'pengumuman' => $pengumuman,
        ]);
    }

    public function edit(PengumumanDesa $pengumuman): View
    {
        $this->authorize('update', $pengumuman);

        return view('kades.pengumuman.edit', [
            'pengumuman' => $pengumuman,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, PengumumanDesa $pengumuman): RedirectResponse
    {
        $this->authorize('update', $pengumuman);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'tipe' => ['required', 'string', 'in:rt,semua'],
            'rt_id' => ['nullable', 'required_if:tipe,rt', 'exists:wilayah,id'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'rt_id.required_if' => 'Pilih wilayah RT tujuan apabila pengumuman ditujukan untuk RT tertentu.',
        ]);

        if ($data['tipe'] === 'semua') {
            $data['rt_id'] = null;
        }

        $data['isi'] = $this->sanitizer->sanitize($data['isi']);
        $data['published_at'] = $data['published_at'] ?? $pengumuman->published_at ?? now();
        $data['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : false;

        $pengumuman->update($data);

        activity('kades_pengumuman')
            ->performedOn($pengumuman)
            ->causedBy(Auth::user())
            ->withProperties(['judul' => $pengumuman->judul, 'tipe' => $pengumuman->tipe])
            ->log("Kades memperbarui pengumuman: {$pengumuman->judul}.");

        return redirect()->route('kades.pengumuman.index')
            ->with('success', 'Pengumuman desa berhasil diperbarui.');
    }

    public function destroy(PengumumanDesa $pengumuman): RedirectResponse
    {
        $this->authorize('delete', $pengumuman);

        $judul = $pengumuman->judul;
        $pengumuman->delete();

        activity('kades_pengumuman')
            ->causedBy(Auth::user())
            ->withProperties(['judul' => $judul])
            ->log("Kades menghapus pengumuman: {$judul}.");

        return redirect()->route('kades.pengumuman.index')
            ->with('success', 'Pengumuman desa berhasil dihapus.');
    }
}
