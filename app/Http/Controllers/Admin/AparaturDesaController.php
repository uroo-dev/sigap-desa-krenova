<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JabatanAparatur;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AparaturDesaRequest;
use App\Models\AparaturDesa;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AparaturDesaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $jabatan = $request->string('jabatan')->toString();
        $status = $request->string('status')->toString();

        $aparatur = AparaturDesa::query()
            ->with(['user', 'warga', 'wilayah', 'parent'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($jabatan !== '', fn ($q) => $q->where('jabatan', $jabatan))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->get()
            ->sortBy(fn (AparaturDesa $a) => [$a->jabatan instanceof JabatanAparatur ? $a->jabatan->urutan() : 99, $a->nama_lengkap])
            ->values();

        $allAktif = AparaturDesa::query()
            ->with(['wilayah', 'parent'])
            ->aktif()
            ->get()
            ->sortBy(fn (AparaturDesa $a) => [$a->jabatan instanceof JabatanAparatur ? $a->jabatan->urutan() : 99, $a->nama_lengkap])
            ->values();

        $hierarchy = [
            'kades' => $allAktif->filter(fn ($a) => $a->jabatan === JabatanAparatur::KEPALA_DESA)->values(),
            'sekdes' => $allAktif->filter(fn ($a) => $a->jabatan === JabatanAparatur::SEKRETARIS_DESA)->values(),
            'kaur' => $allAktif->filter(fn ($a) => in_array($a->jabatan, [JabatanAparatur::KAUR_KEUANGAN, JabatanAparatur::KAUR_UMUM_PERENCANAAN], true))->values(),
            'kasi' => $allAktif->filter(fn ($a) => in_array($a->jabatan, [JabatanAparatur::KASI_PEMERINTAHAN, JabatanAparatur::KASI_KESEJAHTERAAN, JabatanAparatur::KASI_PELAYANAN], true))->values(),
            'kadus' => $allAktif->filter(fn ($a) => $a->jabatan === JabatanAparatur::KEPALA_DUSUN)->values(),
            'rw_rt' => $allAktif->filter(fn ($a) => in_array($a->jabatan, [JabatanAparatur::KETUA_RW, JabatanAparatur::KETUA_RT], true))->values(),
            'staf' => $allAktif->filter(fn ($a) => $a->jabatan === JabatanAparatur::STAF)->values(),
        ];

        return view('admin.aparatur.index', [
            'aparatur' => $aparatur,
            'hierarchy' => $hierarchy,
            'search' => $search,
            'jabatanFilter' => $jabatan,
            'statusFilter' => $status,
            'aktifCount' => AparaturDesa::aktif()->count(),
            'totalCount' => AparaturDesa::count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.aparatur.form', $this->formOptions());
    }

    public function store(AparaturDesaRequest $request): RedirectResponse
    {
        $data = $this->preparePayload($request);
        AparaturDesa::create($data);

        return redirect()
            ->route('admin.aparatur.index')
            ->with('success', "Aparatur desa {$data['nama_lengkap']} berhasil ditambahkan.");
    }

    public function edit(AparaturDesa $aparatur): View
    {
        return view('admin.aparatur.form', array_merge($this->formOptions($aparatur->id), [
            'aparatur' => $aparatur,
        ]));
    }

    public function update(AparaturDesaRequest $request, AparaturDesa $aparatur): RedirectResponse
    {
        $data = $this->preparePayload($request, $aparatur);
        $aparatur->update($data);

        return redirect()
            ->route('admin.aparatur.index')
            ->with('success', "Data aparatur {$aparatur->nama_lengkap} berhasil diperbarui.");
    }

    public function destroy(AparaturDesa $aparatur): RedirectResponse
    {
        $nama = $aparatur->nama_lengkap;
        $aparatur->delete();

        return redirect()
            ->route('admin.aparatur.index')
            ->with('success', "Data aparatur {$nama} berhasil dihapus.");
    }

    /**
     * Unduh / tampilkan SK Pengangkatan (PDF) secara aman dan tercatat.
     */
    public function skPengangkatan(AparaturDesa $aparatur): BinaryFileResponse
    {
        abort_unless(Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false, 403);
        abort_if(blank($aparatur->sk_pengangkatan) || ! Storage::disk('local')->exists($aparatur->sk_pengangkatan), 404);

        activity('aparatur_desa')
            ->performedOn($aparatur)
            ->causedBy(Auth::user())
            ->withProperties(['user_id' => Auth::id(), 'resource' => 'sk_pengangkatan'])
            ->log('Mengunduh berkas SK Pengangkatan aparatur');

        return response()->file(Storage::disk('local')->path($aparatur->sk_pengangkatan));
    }

    /**
     * @return array<string, mixed>
     */
    private function preparePayload(AparaturDesaRequest $request, ?AparaturDesa $existing = null): array
    {
        $data = $request->validated();
        $nikInput = isset($data['nik']) ? trim((string) $data['nik']) : '';
        unset($data['nik']);

        if ($nikInput !== '') {
            $nikHash = hash('sha256', $nikInput);
            $data['nik_hash'] = $nikHash;
            if (empty($data['warga_id'])) {
                $data['warga_id'] = Warga::where('nik_hash', $nikHash)->value('id');
            }
        }

        if ($request->hasFile('foto')) {
            if ($existing?->foto && Storage::disk('public')->exists($existing->foto)) {
                Storage::disk('public')->delete($existing->foto);
            }
            $data['foto'] = $request->file('foto')->store('aparatur/foto', 'public');
        }

        if ($request->hasFile('sk_pengangkatan')) {
            if ($existing?->sk_pengangkatan && Storage::disk('local')->exists($existing->sk_pengangkatan)) {
                Storage::disk('local')->delete($existing->sk_pengangkatan);
            }
            $data['sk_pengangkatan'] = $request->file('sk_pengangkatan')->store('aparatur/sk', 'local');
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?int $excludeId = null): array
    {
        return [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'wargaOptions' => Warga::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
            'wilayahList' => Wilayah::orderBy('tipe')->orderBy('nama')->get(['id', 'nama', 'tipe']),
            'parentOptions' => AparaturDesa::query()
                ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'jabatan']),
        ];
    }
}
