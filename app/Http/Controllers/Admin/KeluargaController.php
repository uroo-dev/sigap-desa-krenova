<?php

namespace App\Http\Controllers\Admin;

use App\Exports\KeluargaExport;
use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

        $keluarga = DB::transaction(function () use ($data): Keluarga {
            $kk = Keluarga::create($data);
            $this->syncKepalaWarga($kk, $data['kepala_warga_id'] ?? null);

            return $kk;
        });

        return redirect()
            ->route('admin.masyarakat.keluarga.show', $keluarga)
            ->with('success', 'Kartu Keluarga baru berhasil dibuat. Silakan tambah anggota keluarga langsung di bawah.');
    }

    /**
     * Pencarian langsung KK berdasarkan No. KK atau nama anggota dan arahkan ke halaman KK & tambah anggota.
     */
    public function lookup(Request $request): RedirectResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect()->route('admin.masyarakat.index', ['tab' => 'keluarga']);
        }

        $digits = preg_replace('/\D/', '', $q);
        if (strlen($digits) === 16) {
            $exact = Keluarga::where('no_kk_hash', hash('sha256', $digits))->first();
            if ($exact) {
                return redirect()->route('admin.masyarakat.keluarga.show', $exact);
            }
        }

        $like = '%'.$q.'%';
        $found = Keluarga::query()
            ->where('alamat', 'like', $like)
            ->orWhereHas('anggota', fn ($sub) => $sub->where('nama_lengkap', 'like', $like))
            ->first();

        if (! $found && strlen($digits) >= 4) {
            $found = Keluarga::query()
                ->orderByDesc('id')
                ->limit(150)
                ->get()
                ->first(fn (Keluarga $k) => str_contains((string) $k->no_kk, $digits));
        }

        if ($found) {
            return redirect()->route('admin.masyarakat.keluarga.show', $found);
        }

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('error', "Kartu Keluarga dengan kata kunci \"{$q}\" tidak ditemukan.");
    }

    public function show(Keluarga $keluarga): View
    {
        $keluarga->load(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota']);
        $canViewFullKk = Auth::user()?->hasRole('admin') ?? false;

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

        $availableWarga = Warga::query()
            ->where(fn ($q) => $q->whereNull('keluarga_id')->orWhere('keluarga_id', '!=', $keluarga->id))
            ->orderBy('nama_lengkap')
            ->limit(200)
            ->get(['id', 'nama_lengkap', 'rt_id']);

        return view('admin.masyarakat.keluarga-show', [
            'keluarga' => $keluarga,
            'canViewFullKk' => $canViewFullKk,
            'availableWarga' => $availableWarga,
            'allKkList' => Keluarga::with(['rt', 'kepalaKeluarga'])->orderByDesc('id')->limit(100)->get(),
        ]);
    }

    /**
     * Tambahkan anggota baru atau tautkan penduduk terdaftar langsung ke dalam KK ini.
     */
    public function storeAnggota(Request $request, Keluarga $keluarga): RedirectResponse
    {
        $mode = $request->input('mode', 'baru');

        if ($mode === 'existing') {
            $validated = $request->validate([
                'existing_warga_id' => ['required', 'exists:warga,id'],
                'status_keluarga' => ['required', Rule::in(array_keys(SiakStandards::STATUS_KELUARGA))],
            ]);

            DB::transaction(function () use ($keluarga, $validated): void {
                $warga = Warga::findOrFail((int) $validated['existing_warga_id']);
                $warga->update([
                    'keluarga_id' => $keluarga->id,
                    'status_keluarga' => $validated['status_keluarga'],
                    'rt_id' => $keluarga->rt_id ?? $warga->rt_id,
                    'alamat' => $warga->alamat ?: $keluarga->alamat,
                ]);
                if ($validated['status_keluarga'] === 'kepala_keluarga') {
                    $this->syncKepalaWarga($keluarga, $warga->id);
                }
            });

            return redirect()
                ->route('admin.masyarakat.keluarga.show', $keluarga)
                ->with('success', 'Penduduk berhasil ditautkan ke dalam Kartu Keluarga ini.');
        }

        $validated = $request->validate([
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail): void {
                    $nik = (string) $value;
                    if ($err = SiakStandards::validateNikStructure($nik)) {
                        $fail($err);

                        return;
                    }
                    if (Warga::where('nik_hash', hash('sha256', $nik))->exists()) {
                        $fail('NIK tersebut sudah terdaftar. Gunakan tab "Tautkan Penduduk Terdaftar".');
                    }
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:80'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'status_keluarga' => ['required', Rule::in(array_keys(SiakStandards::STATUS_KELUARGA))],
            'agama' => ['nullable', 'string', 'max:40'],
            'pekerjaan' => ['nullable', 'string', 'max:80'],
            'status_perkawinan' => ['nullable', 'string', 'max:40'],
        ]);

        DB::transaction(function () use ($keluarga, $validated): void {
            $newWarga = Warga::create([
                'nik' => $validated['nik'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tempat_lahir' => ($validated['tempat_lahir'] ?? '') !== '' ? $validated['tempat_lahir'] : null,
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'status_keluarga' => $validated['status_keluarga'],
                'agama' => ($validated['agama'] ?? '') !== '' ? $validated['agama'] : 'Islam',
                'pekerjaan' => ($validated['pekerjaan'] ?? '') !== '' ? $validated['pekerjaan'] : null,
                'status_perkawinan' => ($validated['status_perkawinan'] ?? '') !== '' ? $validated['status_perkawinan'] : 'Belum Kawin',
                'status_kependudukan' => 'aktif',
                'kewarganegaraan' => 'WNI',
                'keluarga_id' => $keluarga->id,
                'rt_id' => $keluarga->rt_id,
                'alamat' => $keluarga->alamat,
            ]);

            if ($validated['status_keluarga'] === 'kepala_keluarga') {
                $this->syncKepalaWarga($keluarga, $newWarga->id);
            }
        });

        return redirect()
            ->route('admin.masyarakat.keluarga.show', $keluarga)
            ->with('success', 'Anggota keluarga baru berhasil ditambahkan ke KK ini.');
    }

    /**
     * Lepaskan penduduk dari keanggotaan KK ini.
     */
    public function removeAnggota(Keluarga $keluarga, Warga $warga): RedirectResponse
    {
        if ((int) $warga->keluarga_id !== (int) $keluarga->id) {
            return back()->with('error', 'Warga tersebut bukan anggota Kartu Keluarga ini.');
        }

        DB::transaction(function () use ($keluarga, $warga): void {
            if ((int) $keluarga->kepala_warga_id === (int) $warga->id) {
                $keluarga->update(['kepala_warga_id' => null]);
            }

            $warga->update([
                'keluarga_id' => null,
                'status_keluarga' => 'lainnya',
            ]);
        });

        return back()->with('success', "{$warga->nama_lengkap} dilepaskan dari Kartu Keluarga.");
    }

    /**
     * Pratinjau & cetak Kartu Keluarga (KK) format resmi Pemerintah Indonesia (web print / PDF).
     */
    public function preview(Request $request, Keluarga $keluarga): View|Response
    {
        $keluarga->load(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota']);
        $canViewFull = Auth::user()?->hasRole('admin') ?? false;

        if ($canViewFull) {
            activity('akses_kk')
                ->performedOn($keluarga)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'source' => 'cetak_kk'])
                ->log('Membuka pratinjau cetak Kartu Keluarga');
        }

        $identitas = [
            'nama_desa' => pengaturan('nama_desa', 'Desa Contoh'),
            'kecamatan' => pengaturan('kecamatan', '-'),
            'kabupaten' => pengaturan('kabupaten', '-'),
            'provinsi' => pengaturan('provinsi', '-'),
            'kode_pos' => pengaturan('kode_pos', '-'),
        ];

        $kades = \App\Models\AparaturDesa::aktif()
            ->where('jabatan', \App\Enums\JabatanAparatur::KEPALA_DESA->value)
            ->first();

        $viewData = [
            'keluarga' => $keluarga,
            'kepala' => $keluarga->resolvedKepala(),
            'canViewFull' => $canViewFull,
            'identitas' => $identitas,
            'namaKepalaPemerintahan' => $kades?->nama_lengkap ?? pengaturan('nama_kepala_desa', 'Kepala Desa'),
        ];

        if ($request->query('format') === 'pdf') {
            $pdf = Pdf::loadView('pdf.kk', $viewData)->setPaper('a4', 'landscape');
            $filename = 'kartu-keluarga-'.($keluarga->id).'.pdf';

            return $pdf->stream($filename);
        }

        return view('admin.masyarakat.keluarga-preview', $viewData);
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
