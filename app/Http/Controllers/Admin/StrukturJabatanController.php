<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StrukturJabatanRequest;
use App\Models\AparaturDesa;
use App\Models\StrukturJabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class StrukturJabatanController extends Controller
{
    public function store(StrukturJabatanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $baseSlug = Str::slug($data['nama'], '_') ?: 'jabatan';
        $kode = $baseSlug;
        $counter = 2;

        while (StrukturJabatan::query()->where('kode', $kode)->exists()) {
            $kode = $baseSlug.'_'.$counter;
            $counter++;
        }

        StrukturJabatan::query()->create([
            'kode' => $kode,
            'nama' => $data['nama'],
            'bagian' => $data['bagian'],
            'parent_id' => $data['parent_id'] ?? null,
            'urutan' => (int) ($data['urutan'] ?? (StrukturJabatan::query()->max('urutan') + 1)),
            'wajib_wilayah' => $request->boolean('wajib_wilayah'),
            'tampil_di_bagan' => $request->boolean('tampil_di_bagan', true),
            'aktif' => $request->boolean('aktif', true),
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return redirect()
            ->route('admin.aparatur.index')
            ->with('success', "Jabatan \"{$data['nama']}\" berhasil ditambahkan ke struktur bagan.");
    }

    public function update(StrukturJabatanRequest $request, StrukturJabatan $jabatan): RedirectResponse
    {
        $data = $request->validated();

        $jabatan->update([
            'nama' => $data['nama'],
            'bagian' => $data['bagian'],
            'parent_id' => $data['parent_id'] ?? null,
            'urutan' => (int) ($data['urutan'] ?? $jabatan->urutan),
            'wajib_wilayah' => $request->boolean('wajib_wilayah'),
            'tampil_di_bagan' => $request->boolean('tampil_di_bagan'),
            'aktif' => $request->boolean('aktif', true),
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return redirect()
            ->route('admin.aparatur.index')
            ->with('success', "Struktur jabatan \"{$jabatan->nama}\" berhasil diperbarui.");
    }

    public function destroy(StrukturJabatan $jabatan): RedirectResponse
    {
        $activeCount = AparaturDesa::query()
            ->where('struktur_jabatan_id', $jabatan->id)
            ->count();

        if ($activeCount > 0) {
            return redirect()
                ->route('admin.aparatur.index')
                ->with('error', "Jabatan \"{$jabatan->nama}\" masih dipakai oleh {$activeCount} data aparatur. Hapus atau pindahkan pejabatnya terlebih dahulu.");
        }

        // Lepaskan relasi dari record soft-deleted agar aman dihapus
        AparaturDesa::withTrashed()
            ->where('struktur_jabatan_id', $jabatan->id)
            ->update(['struktur_jabatan_id' => null]);

        $nama = $jabatan->nama;
        $jabatan->delete();

        return redirect()
            ->route('admin.aparatur.index')
            ->with('success', "Jabatan \"{$nama}\" dihapus dari struktur bagan.");
    }
}
