<?php

namespace App\Http\Controllers\Admin;

use App\Exports\KeluargaExport;
use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KeluargaController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.masyarakat.index', ['tab' => 'keluarga']);
    }

    public function create(): View
    {
        return view('admin.masyarakat.keluarga-form', [
            'rtList' => Wilayah::rt()->with(['parent', 'dusun'])->orderBy('nama')->get(),
            'wargaOptions' => Warga::orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'keluarga_id', 'status_keluarga']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateKeluarga($request);

        DB::transaction(function () use ($data): void {
            $keluarga = Keluarga::create($data);
            $this->syncKepalaWarga($keluarga, $data['kepala_warga_id'] ?? null);
        });

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('success', 'Kartu keluarga baru berhasil ditambahkan.');
    }

    public function show(Keluarga $keluarga): View
    {
        $keluarga->load(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota']);
        $canViewFullKk = Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false;

        if ($canViewFullKk) {
            Log::info('Akses detail nomor KK lengkap', [
                'user_id' => Auth::id(),
                'keluarga_id' => $keluarga->id,
            ]);

            activity('akses_kk')
                ->performedOn($keluarga)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip()])
                ->log('Melihat nomor Kartu Keluarga lengkap');
        }

        return view('admin.masyarakat.keluarga-show', [
            'keluarga' => $keluarga,
            'canViewFullKk' => $canViewFullKk,
        ]);
    }

    public function edit(Keluarga $keluarga): View
    {
        $keluarga->load('anggota');

        return view('admin.masyarakat.keluarga-form', [
            'keluarga' => $keluarga,
            'rtList' => Wilayah::rt()->with(['parent', 'dusun'])->orderBy('nama')->get(),
            'wargaOptions' => Warga::orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'keluarga_id', 'status_keluarga']),
        ]);
    }

    public function update(Request $request, Keluarga $keluarga): RedirectResponse
    {
        $data = $this->validateKeluarga($request, $keluarga->id);

        DB::transaction(function () use ($keluarga, $data): void {
            $keluarga->update($data);
            $this->syncKepalaWarga($keluarga, $data['kepala_warga_id'] ?? null);
        });

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('success', 'Data kartu keluarga berhasil diperbarui.');
    }

    public function destroy(Keluarga $keluarga): RedirectResponse
    {
        if ($keluarga->anggota()->exists()) {
            return back()->with('error', 'Kartu keluarga tidak dapat dihapus karena masih memiliki anggota warga.');
        }

        $keluarga->delete();

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('success', 'Kartu keluarga berhasil dihapus.');
    }

    /**
     * Ekspor data Kartu Keluarga ke Excel dengan No. KK tersensor default.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $fullKk = $request->boolean('full_kk') && (Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false);
        $rtId = $request->filled('rt_id') ? $request->integer('rt_id') : null;
        $statusKk = $request->filled('status_kk') ? $request->string('status_kk')->toString() : null;

        if ($fullKk) {
            Log::info('Export Excel Kartu Keluarga dengan No. KK lengkap', [
                'user_id' => Auth::id(),
                'rt_id' => $rtId,
                'status_kk' => $statusKk,
            ]);

            activity('akses_kk')
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'rt_id' => $rtId, 'status_kk' => $statusKk])
                ->log('Ekspor Excel Kartu Keluarga dengan No. KK lengkap');
        }

        $filename = $fullKk ? 'data-keluarga-lengkap.xlsx' : 'data-keluarga-masked.xlsx';

        return Excel::download(new KeluargaExport($fullKk, $rtId, $statusKk), $filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKeluarga(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'no_kk' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($ignoreId): void {
                    $noKk = (string) $value;
                    if ($structError = SiakStandards::validateNoKkStructure($noKk)) {
                        $fail($structError);

                        return;
                    }

                    $exists = Keluarga::query()
                        ->where('no_kk_hash', hash('sha256', $noKk))
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('Nomor Kartu Keluarga sudah terdaftar.');
                    }
                },
            ],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'kepala_warga_id' => ['nullable', 'exists:warga,id'],
            'alamat' => ['nullable', 'string'],
            'tanggal_terbit_kk' => ['nullable', 'date'],
            'status_kk' => ['sometimes', Rule::in(array_keys(SiakStandards::STATUS_KK))],
            'kode_klasifikasi' => ['nullable', 'string', 'max:40'],
        ]);
    }

    private function syncKepalaWarga(Keluarga $keluarga, ?int $kepalaWargaId): void
    {
        if (! $kepalaWargaId) {
            return;
        }

        // Pastikan hanya 1 anggota bertindak sebagai kepala_keluarga di dalam KK ini
        Warga::where('keluarga_id', $keluarga->id)
            ->where('status_keluarga', 'kepala_keluarga')
            ->where('id', '!=', $kepalaWargaId)
            ->update(['status_keluarga' => 'lainnya']);

        $kepala = Warga::find($kepalaWargaId);
        if ($kepala) {
            $kepala->update([
                'keluarga_id' => $keluarga->id,
                'status_keluarga' => 'kepala_keluarga',
                'rt_id' => $keluarga->rt_id ?? $kepala->rt_id,
            ]);
            $keluarga->update(['kepala_warga_id' => $kepala->id]);
        }
    }
}
