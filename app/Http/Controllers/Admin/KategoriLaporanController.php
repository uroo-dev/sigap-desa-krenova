<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PrioritasLaporan;
use App\Http\Controllers\Controller;
use App\Models\KategoriLaporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriLaporanController extends Controller
{
    public function index(): View
    {
        return view('admin.kategori-laporan.index', [
            'kategori' => KategoriLaporan::latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.kategori-laporan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'ikon' => ['nullable', 'string', 'max:64'],
            'prioritas_bawaan' => ['nullable', Rule::enum(PrioritasLaporan::class)],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        $data['slug'] = $this->generateUniqueSlug($data['nama']);
        $data['prioritas_bawaan'] = $data['prioritas_bawaan'] ?? PrioritasLaporan::SEDANG->value;
        $data['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        KategoriLaporan::create($data);

        return redirect()->route('admin.kategori-laporan.index')
            ->with('success', 'Kategori dibuat.');
    }

    public function edit(KategoriLaporan $kategoriLaporan): View
    {
        return view('admin.kategori-laporan.edit', ['kategori' => $kategoriLaporan]);
    }

    public function update(Request $request, KategoriLaporan $kategoriLaporan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'ikon' => ['nullable', 'string', 'max:64'],
            'prioritas_bawaan' => ['nullable', Rule::enum(PrioritasLaporan::class)],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        $data['slug'] = $this->generateUniqueSlug($data['nama'], $kategoriLaporan->id);
        $data['prioritas_bawaan'] = $data['prioritas_bawaan'] ?? $kategoriLaporan->prioritasBawaan()->value;
        $data['aktif'] = $request->boolean('aktif');

        $kategoriLaporan->update($data);

        return redirect()->route('admin.kategori-laporan.index')
            ->with('success', 'Kategori diperbarui.');
    }

    public function destroy(KategoriLaporan $kategoriLaporan): RedirectResponse
    {
        try {
            $kategoriLaporan->delete();

            return back()->with('success', 'Kategori berhasil dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh laporan.');
        }
    }

    private function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($nama);
        $slug = $baseSlug;
        $counter = 1;

        while (
            KategoriLaporan::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
